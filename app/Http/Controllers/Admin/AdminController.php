<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\GameSession;
use App\Models\GameSetting;
use App\Models\Prize;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    private function requireAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'ADMIN', 403);
    }

    public function dashboard(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $from = $request->query('from');
        $to = $request->query('to');
        $dateFilter = fn ($query) => $query
            ->when($from, fn ($q) => $q->whereDate('started_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('started_at', '<=', $to));
        $sessionsQuery = $dateFilter(GameSession::query());
        $tracksAnswers = Schema::hasColumn('session_questions', 'selected_answer_id');
        $answers = $tracksAnswers
            ? DB::table('session_questions')->join('game_sessions', 'game_sessions.id', '=', 'session_questions.session_id')
                ->whereNotNull('session_questions.selected_answer_id')
                ->when($from, fn ($q) => $q->whereDate('game_sessions.started_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('game_sessions.started_at', '<=', $to))
            : null;
        $stats = [
            'users' => User::count(),
            'questions' => Question::where('active', true)->count(),
            'sessions' => (clone $sessionsQuery)->count(),
            'highestPrize' => (int) (clone $sessionsQuery)->max('prize_amount'),
            'totalAnswers' => $answers ? (clone $answers)->count() : 0,
            'correctAnswers' => $answers ? (clone $answers)->whereColumn('session_questions.selected_answer_id', 'session_questions.correct_answer_id')->count() : 0,
            'statuses' => (clone $sessionsQuery)->select('status', DB::raw('count(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status'),
        ];
        $stats['correctRate'] = $stats['totalAnswers'] ? (int) round($stats['correctAnswers'] * 100 / $stats['totalAnswers']) : 0;
        return view('admin', compact('stats', 'from', 'to', 'tracksAnswers'));
    }

    public function users(Request $request)
    {
        $this->requireAdmin();
        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');
        $status = $request->query('status');
        $hasUsername = Schema::hasColumn('users', 'username');
        $users = User::query()
            ->when($search, fn ($query) => $query->where(fn ($where) => $where
                ->when($hasUsername, fn ($matching) => $matching->where('username', 'like', "%{$search}%"))
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(in_array($role, ['ADMIN', 'PLAYER'], true), fn ($query) => $query->where('role', $role))
            ->when(in_array($status, ['true', 'false'], true), fn ($query) => $query->where('active', $status === 'true'))
            ->orderByDesc('created_at')->paginate(10)->withQueryString();
        $editUser = $request->filled('edit') ? User::findOrFail($request->integer('edit')) : null;
        return view('admin.users', compact('users', 'search', 'role', 'status', 'editUser'));
    }

    public function updateUser(Request $request, User $user)
    {
        $this->requireAdmin();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'phone' => ['nullable', 'string', 'max:12', 'regex:/^(?:0[0-9]{9}|\+84[0-9]{9})$/'],
        ]);
        if (!Schema::hasColumn('users', 'phone')) {
            unset($data['phone']);
        }
        $user->update($data);
        return back()->with('success', 'Đã cập nhật tài khoản.');
    }

    public function updateUserStatus(Request $request, User $user)
    {
        $this->requireAdmin();
        abort_if($user->role === 'ADMIN', 403, 'Không thể khóa tài khoản quản trị tại đây.');
        $data = $request->validate(['active' => 'required|boolean']);
        $user->active = (bool) $data['active'];
        $user->save();
        return back()->with('success', $user->active ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản.');
    }

    public function updateUserRole(Request $request, User $user)
    {
        $this->requireAdmin();
        abort_if($user->is(auth()->user()), 403, 'Không thể đổi vai trò của chính mình.');
        $data = $request->validate(['role' => 'required|in:ADMIN,PLAYER']);
        $user->role = $data['role'];
        $user->save();
        return back()->with('success', 'Đã cập nhật vai trò.');
    }

    public function questions(Request $request, ?Question $editingQuestion = null)
    {
        $this->requireAdmin();
        $search = trim((string) $request->query('search', ''));
        $difficulty = $request->query('difficulty_id');
        $category = trim((string) $request->query('category', ''));
        $questions = Question::with(['answers', 'difficulty'])->where('active', true)
            ->when($search, fn ($query) => $query->where('content', 'like', "%{$search}%"))
            ->when($difficulty, fn ($query) => $query->where('difficulty_id', $difficulty))
            ->when($category, fn ($query) => $query->where('category', 'like', "%{$category}%"))
            ->latest()->paginate(10)->withQueryString();
        $difficulties = DB::table('difficulties')->orderBy('id')->get();
        return view('admin.questions.index', compact('questions', 'difficulties', 'search', 'difficulty', 'category', 'editingQuestion'));
    }

    public function createQuestion(Request $request)
    {
        $this->requireAdmin();
        $question = new Question(['active' => true]);
        $question->setRelation('answers', collect(range(1, 4))->map(fn () => new Answer(['answer_text' => ''])));
        return $this->questions($request, $question);
    }

    public function editQuestion(Request $request, Question $question)
    {
        $this->requireAdmin();
        $question->load(['answers' => fn ($query) => $query->where('active', true)->orderBy('id')]);
        return $this->questions($request, $question);
    }

    public function saveQuestion(Request $request, ?Question $question = null)
    {
        $this->requireAdmin();
        $data = $request->validate([
            'content' => 'required|string|max:5000',
            'difficulty_id' => 'required|exists:difficulties,id',
            'category' => 'required|string|max:100',
            'explanation' => 'nullable|string|max:5000',
            'answers' => 'required|array|min:2|max:4',
            'answers.*.answer_text' => 'required|string|max:500',
            'correct_index' => 'required|integer|between:0,3',
        ]);
        DB::transaction(function () use ($data, $question) {
            $model = $question ?? new Question();
            $model->fill([
                'content' => $data['content'], 'difficulty_id' => $data['difficulty_id'],
                'category' => $data['category'], 'explanation' => $data['explanation'] ?? null, 'active' => true,
            ])->save();
            $oldAnswers = $model->answers()->where('active', true)->orderBy('id')->get();
            foreach ($data['answers'] as $index => $answer) {
                $answerModel = $oldAnswers->get($index) ?? new Answer();
                $answerModel->fill([
                    'answer_text' => $answer['answer_text'],
                    'is_correct' => $index === (int) $data['correct_index'],
                    'active' => true,
                ]);
                $model->answers()->save($answerModel);
            }
            foreach ($oldAnswers->slice(count($data['answers'])) as $removedAnswer) {
                $removedAnswer->active = false;
                $removedAnswer->save();
            }
        });
        return redirect('/admin/questions')->with('success', $question ? 'Đã cập nhật câu hỏi.' : 'Đã thêm câu hỏi.');
    }

    public function deactivateQuestion(Question $question)
    {
        $this->requireAdmin();
        $question->active = false;
        $question->save();
        return back()->with('success', 'Đã gỡ câu hỏi khỏi ngân hàng.');
    }

    public function prizes()
    {
        $this->requireAdmin();
        $prizes = Prize::where('deleted', false)->orderBy('current_level')->get();
        return view('admin.prizes', compact('prizes'));
    }

    public function updatePrize(Request $request, int $level)
    {
        $this->requireAdmin();
        $data = $request->validate(['money' => 'required|integer|min:0|max:10000000000']);
        $prize = Prize::findOrFail($level);
        $prize->money = $data['money'];
        $prize->deleted = false;
        $prize->save();
        return back()->with('success', 'Đã cập nhật mức thưởng.');
    }

    public function reports(Request $request)
    {
        $this->requireAdmin();
        $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $sessions = GameSession::query()
            ->whereDate('started_at', '>=', $from)
            ->whereDate('started_at', '<=', $to);
        $tracksAnswers = Schema::hasColumn('session_questions', 'selected_answer_id');
        $answerQuery = $tracksAnswers
            ? DB::table('session_questions')
                ->join('game_sessions', 'game_sessions.id', '=', 'session_questions.session_id')
                ->whereNotNull('session_questions.selected_answer_id')
                ->whereDate('game_sessions.started_at', '>=', $from)
                ->whereDate('game_sessions.started_at', '<=', $to)
            : null;

        $stats = [
            'players' => User::where('role', 'PLAYER')->count(),
            'sessions' => (clone $sessions)->count(),
            'questions' => Question::where('active', true)->count(),
            'highestPrize' => (int) (clone $sessions)->max('prize_amount'),
            'correctAnswers' => $answerQuery ? (clone $answerQuery)
                ->whereColumn('session_questions.selected_answer_id', 'session_questions.correct_answer_id')->count() : 0,
            'totalAnswers' => $answerQuery ? (clone $answerQuery)->count() : 0,
            'statuses' => (clone $sessions)->select('status', DB::raw('count(*) as aggregate'))
                ->groupBy('status')->pluck('aggregate', 'status'),
        ];
        $stats['incorrectAnswers'] = $stats['totalAnswers'] - $stats['correctAnswers'];
        $stats['correctRate'] = $stats['totalAnswers']
            ? (int) round($stats['correctAnswers'] * 100 / $stats['totalAnswers']) : 0;
        $stats['incorrectRate'] = $stats['totalAnswers'] ? 100 - $stats['correctRate'] : 0;
        $stats['winner'] = (clone $sessions)->with('user')->orderByDesc('prize_amount')->first()?->user?->name;
        $outcomes = [
            'WON' => 'Chiến thắng',
            'STOPPED' => 'Dừng cuộc chơi',
            'LOST' => 'Trả lời sai / Hết giờ',
        ];
        $outcomeRates = collect($outcomes)->mapWithKeys(fn ($label, $status) => [
            $status => [
                'label' => $label,
                'count' => (int) ($stats['statuses'][$status] ?? 0),
                'rate' => $stats['sessions'] ? (int) round(($stats['statuses'][$status] ?? 0) * 100 / $stats['sessions']) : 0,
            ],
        ]);
        $categories = $this->reportCategoryStats($from, $to, $tracksAnswers);

        return view('admin.reports', compact('from', 'to', 'stats', 'outcomeRates', 'categories', 'tracksAnswers'));
    }

    public function exportReports(Request $request)
    {
        $this->requireAdmin();
        $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $categories = $this->reportCategoryStats(
            $from,
            $to,
            Schema::hasColumn('session_questions', 'selected_answer_id')
        );
        $sessions = GameSession::query()
            ->whereDate('started_at', '>=', $from)
            ->whereDate('started_at', '<=', $to);
        $totalAnswers = (int) $categories->sum('question_count');
        $correctAnswers = (int) $categories->sum('correct_count');
        $summary = [
            'Người chơi' => User::where('role', 'PLAYER')->count(),
            'Lượt chơi' => (clone $sessions)->count(),
            'Câu hỏi đang hoạt động' => Question::where('active', true)->count(),
            'Tiền thưởng cao nhất' => number_format((int) (clone $sessions)->max('prize_amount')).' đ',
            'Tỷ lệ trả lời đúng' => ($totalAnswers ? (int) round($correctAnswers * 100 / $totalAnswers) : 0).'%',
        ];

        return response()->streamDownload(function () use ($categories, $from, $to, $summary) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Báo cáo thống kê', $from, $to]);
            foreach ($summary as $label => $value) {
                fputcsv($output, [$label, $value]);
            }
            fputcsv($output, []);
            fputcsv($output, ['Danh mục', 'Phạm vi câu hỏi', 'Số lượng', 'Tỷ lệ đúng', 'Đánh giá']);
            foreach ($categories as $index => $category) {
                fputcsv($output, [
                    str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    $category->category ?: 'Chưa phân loại',
                    $category->question_count,
                    $category->correct_rate.'%',
                    $category->evaluation,
                ]);
            }
            fclose($output);
        }, 'bao-cao-thong-ke-'.$from.'-'.$to.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function reportCategoryStats(string $from, string $to, bool $tracksAnswers)
    {
        $questionCount = $tracksAnswers
            ? 'sum(case when game_sessions.id is not null and session_questions.selected_answer_id is not null then 1 else 0 end)'
            : '0';
        $correctCount = $tracksAnswers
            ? 'sum(case when game_sessions.id is not null and session_questions.selected_answer_id = session_questions.correct_answer_id then 1 else 0 end)'
            : '0';

        return DB::table('questions')
            ->leftJoin('session_questions', 'session_questions.question_id', '=', 'questions.id')
            ->leftJoin('game_sessions', function ($join) use ($from, $to) {
                $join->on('game_sessions.id', '=', 'session_questions.session_id')
                    ->whereDate('game_sessions.started_at', '>=', $from)
                    ->whereDate('game_sessions.started_at', '<=', $to);
            })
            ->where('questions.active', true)
            ->select(
                'questions.category',
                DB::raw($questionCount.' as question_count'),
                DB::raw($correctCount.' as correct_count')
            )
            ->groupBy('questions.category')
            ->orderBy('questions.category')
            ->get()
            ->map(function ($row) {
                $row->correct_rate = $row->question_count
                    ? (int) round($row->correct_count * 100 / $row->question_count) : 0;
                $row->evaluation = !$row->question_count ? 'Chưa có dữ liệu'
                    : ($row->correct_rate >= 70 ? 'Ổn định'
                        : ($row->correct_rate >= 50 ? 'Cần ôn tập' : 'Cần cải thiện'));
                return $row;
            });
    }

    public function settings()
    {
        $this->requireAdmin();
        $questionSeconds = GameSetting::questionSeconds();
        $prizes = Prize::where('deleted', false)->orderBy('current_level')->get()->keyBy('current_level');
        return view('admin.settings', compact('questionSeconds', 'prizes'));
    }

    public function updateSettings(Request $request)
    {
        $this->requireAdmin();
        $data = $request->validate(['question_seconds' => 'required|integer|min:10|max:180']);
        GameSetting::query()->updateOrCreate(['id' => 1], $data);
        return back()->with('success', 'Đã lưu cài đặt trò chơi.');
    }

    public function resetSettings()
    {
        $this->requireAdmin();
        GameSetting::query()->updateOrCreate(['id' => 1], ['question_seconds' => 30]);
        return back()->with('success', 'Đã khôi phục cài đặt mặc định.');
    }

    public function importForm()
    {
        $this->requireAdmin();
        $difficulties = DB::table('difficulties')->orderBy('id')->get();
        return view('admin.import', compact('difficulties'));
    }

    public function importQuestions(Request $request)
    {
        $this->requireAdmin();
        $rows = $request->input('rows');
        if (!$rows) {
            $rows = json_decode((string) $request->input('rows_json'), true);
        }
        if (!is_array($rows)) {
            return back()->withInput()->withErrors(['rows_json' => 'JSON không hợp lệ. Hãy dán danh sách câu hỏi theo mẫu.']);
        }
        $request->merge(['rows' => $rows]);
        $data = $request->validate([
            'rows' => 'required|array|min:1|max:200',
            'rows.*.content' => 'required|string|max:5000',
            'rows.*.difficulty_id' => 'required|exists:difficulties,id',
            'rows.*.category' => 'required|string|max:100',
            'rows.*.explanation' => 'nullable|string|max:5000',
            'rows.*.answers' => 'required|array|min:2|max:4',
            'rows.*.answers.*.answer_text' => 'required|string|max:500',
            'rows.*.answers.*.is_correct' => 'nullable|boolean',
        ]);
        $contents = collect($data['rows'])->pluck('content');
        if ($contents->duplicates()->isNotEmpty() || Question::whereIn('content', $contents)->exists()) {
            return back()->withInput()->withErrors(['rows_json' => 'Có câu hỏi bị trùng trong lô hoặc đã tồn tại trong ngân hàng.']);
        }
        foreach ($data['rows'] as $index => $row) {
            if (collect($row['answers'])->filter(fn ($answer) => !empty($answer['is_correct']))->count() !== 1) {
                return back()->withInput()->withErrors(['rows_json' => 'Câu số '.($index + 1).' phải có đúng một đáp án đúng.']);
            }
        }
        DB::transaction(function () use ($data) {
            foreach ($data['rows'] as $row) {
                $question = Question::create([
                    'content' => $row['content'], 'difficulty_id' => $row['difficulty_id'],
                    'category' => $row['category'], 'explanation' => $row['explanation'] ?? null, 'active' => true,
                ]);
                foreach ($row['answers'] as $answer) {
                    $question->answers()->create(['answer_text' => $answer['answer_text'], 'is_correct' => !empty($answer['is_correct']), 'active' => true]);
                }
            }
        });
        return redirect('/admin/questions')->with('success', 'Đã nhập '.count($data['rows']).' câu hỏi.');
    }
    public function history(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'status' => 'nullable|in:IN_PROGRESS,WIN,LOSE,STOP,WON,LOST,STOPPED']);
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $from = $request->query('from');
        $to = $request->query('to');
        $hasUsername = Schema::hasColumn('users', 'username');
        $sessions = GameSession::with('user')
            ->when($search, fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->when($hasUsername, fn ($matching) => $matching->where('username', 'like', "%{$search}%"))
                ->orWhere('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($status, fn ($query) => $query->where('status', ['WIN'=>'WON','LOSE'=>'LOST','STOP'=>'STOPPED','IN_PROGRESS'=>'IN_PROGRESS'][$status] ?? $status))
            ->when($from, fn ($query) => $query->whereDate('started_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('started_at', '<=', $to))
            ->when(Schema::hasColumn('session_questions', 'selected_answer_id'), fn ($query) => $query->withCount(['questions as correct_count' => fn ($q) => $q->whereColumn('selected_answer_id', 'correct_answer_id')]))
            ->latest('started_at')->paginate(10)->withQueryString();
        return view('admin.history', compact('sessions', 'search', 'status', 'from', 'to'));
    }

    public function historyDetail(GameSession $session)
    {
        $this->requireAdmin();
        $session->load(['user', 'questions']);
        return view('admin.history-detail', compact('session'));
    }
}
