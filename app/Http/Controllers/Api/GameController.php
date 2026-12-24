<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ManagesGameSessions;
use App\Http\Controllers\Controller;
use App\Models\GameSession;
use App\Models\Prize;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** JSON endpoints for questions and game sessions. */
class GameController extends Controller
{
    use ManagesGameSessions;

    public function apiQuestions(Request $request)
    {
        $questions = Question::with(['answers' => fn ($query) => $query->where('active', true)]);

        if ($request->filled('search')) {
            $questions->where('content', 'like', '%'.$request->query('search').'%');
        }

        if ($request->filled('difficultyId')) {
            $questions->where('difficulty_id', $request->query('difficultyId'));
        }

        $page = $questions->paginate(min(100, $request->integer('size', 10)));
        $page->getCollection()->transform(fn ($question) => [
            'id' => $question->id,
            'content' => $question->content,
            'difficulty_id' => $question->difficulty_id,
            'category' => $question->category,
            'answers' => $question->answers->map(fn ($answer) => [
                'id' => $answer->id,
                'answer_text' => $answer->answer_text,
            ])->values(),
        ]);

        return $page;
    }

    public function prizes()
    {
        $prizes = Prize::where('deleted', false)->orderBy('current_level')->get()
            ->map(fn ($prize) => ['currentLevel' => (int) $prize->current_level, 'money' => (int) $prize->money]);

        return response()->json(['data' => $prizes]);
    }

    public function history(Request $request)
    {
        $size = max(1, min(100, $request->integer('size', 10)));
        $number = max(0, $request->integer('page', 0));
        $page = $request->user()->sessions()->with('user')->latest('started_at')->paginate($size, ['*'], 'page', $number + 1);

        return response()->json(['data' => [
            'content' => $page->getCollection()->map(fn ($session) => $this->sessionPayload($session))->values(),
            'number' => $number,
            'totalPages' => $page->lastPage(),
            'totalElements' => $page->total(),
            'size' => $size,
        ]]);
    }

    public function historyDetail(GameSession $session)
    {
        $this->owned($session);

        return response()->json(['data' => [
            'session' => $this->sessionPayload($session),
            'answers' => $this->answerHistoryRows($session),
        ]]);
    }

    public function answerHistory(GameSession $session)
    {
        $this->owned($session);

        return response()->json(['data' => $this->answerHistoryRows($session)]);
    }

    private function answerHistoryRows(GameSession $session)
    {
        return $session->questions()->whereNotNull('selected_answer_id')->orderBy('level')->get()
            ->map(function ($question) {
                $answers = collect($question->answers_snapshot);
                $chosen = $answers->first(fn ($answer) => (int) $answer['id'] === (int) $question->selected_answer_id);
                $correct = $answers->first(fn ($answer) => (int) $answer['id'] === (int) $question->correct_answer_id);

                return [
                    'playerAnswerId' => $question->id,
                    'level' => (int) $question->level,
                    'content' => $question->content_snapshot,
                    'chosenAnswerText' => $chosen['text'] ?? null,
                    'correctAnswer' => $correct ? ['answerText' => $correct['text']] : null,
                    'isCorrect' => (int) $question->selected_answer_id === (int) $question->correct_answer_id,
                ];
            })->values();
    }

    public function apiStart(Request $request)
    {
        $session = DB::transaction(function () use ($request) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $active = $user->sessions()->where('status', 'IN_PROGRESS')->latest('id')->lockForUpdate()->first();
            if ($active && ! $this->expire($active)) {
                abort(409, 'Bạn đang có một phiên chơi.');
            }

            return $this->createSession($user);
        });

        return response()->json(['data' => $this->sessionPayload($session)], 201);
    }

    public function apiCurrent(GameSession $session)
    {
        $this->owned($session);

        $this->expire($session);

        return response()->json(['data' => $this->sessionPayload($session)]);
    }

    public function currentQuestion(GameSession $session)
    {
        $this->owned($session);
        if ($this->expire($session)) {
            return response()->json(['message' => 'Đã hết thời gian trả lời.'], 409);
        }
        abort_unless($session->status === 'IN_PROGRESS', 409, 'Phiên chơi đã kết thúc.');
        abort_if($this->sessionPayload($session)['answered'], 409, 'Câu hiện tại đã được trả lời.');

        return response()->json(['data' => $this->publicQuestion($session)]);
    }

    public function apiAnswer(Request $request, GameSession $session)
    {
        $request->merge([
            'question_id' => $request->input('questionId', $request->input('question_id')),
            'answer_id' => $request->input('answerId', $request->input('answer_id')),
        ]);
        $data = $request->validate(['question_id' => 'required|integer', 'answer_id' => 'required|integer']);
        $result = $this->submitAnswer($session, (int) $data['question_id'], (int) $data['answer_id']);
        if ($result['expired']) {
            return response()->json(['message' => 'Đã hết thời gian trả lời.', 'timeout' => true], 409);
        }

        $updated = $result['session'];
        return response()->json([
            'data' => [
                'correct' => $result['correct'],
                'correctAnswerId' => (int) $result['question']->correct_answer_id,
                'explanation' => $result['question']->explanation_snapshot,
                'session' => $this->sessionPayload($updated),
            ],
        ]);
    }

    public function apiStop(GameSession $session)
    {
        $result = $this->stopSession($session);
        if ($result['expired']) {
            return response()->json(['message' => 'Đã hết thời gian trả lời.', 'data' => $session], 409);
        }
        $session = $result['session'];

        return response()->json(['data' => $this->sessionPayload($session)]);
    }

    public function nextQuestion(GameSession $session)
    {
        $session = $this->advanceQuestion($session);

        return response()->json(['data' => $this->publicQuestion($session)]);
    }

    public function lifelines(GameSession $session)
    {
        $this->owned($session);
        $used = $session->used_lifelines ?? [];
        $types = ['FIFTY_FIFTY', 'AUDIENCE', 'PHONE', 'EXPERT'];

        return response()->json(['data' => collect($types)->map(function ($type) use ($used) {
            $entry = $used[$type] ?? null;

            return [
                'type' => $type,
                'used' => $entry !== null,
                'level' => $entry['level'] ?? null,
                'result' => $entry['result'] ?? null,
            ];
        })->values()]);
    }

    public function useNamedLifeline(GameSession $session, string $type)
    {
        $types = [
            'fifty-fifty' => 'FIFTY_FIFTY',
            'audience' => 'AUDIENCE',
            'phone' => 'PHONE',
            'expert' => 'EXPERT',
        ];
        abort_unless(isset($types[$type]), 404);

        $request = request();
        $request->merge(['type' => $types[$type]]);
        $result = $this->useLifeline($request, $session);

        return response()->json(['data' => $result->getData(true)], $result->getStatusCode());
    }

    public function apiResult(GameSession $session)
    {
        $this->owned($session);

        if ($this->expire($session)) {
            return response()->json(['message' => 'Đã hết thời gian trả lời.'], 409);
        }
        abort_unless($session->status !== 'IN_PROGRESS', 409, 'Phiên chơi đang diễn ra.');

        return response()->json(['data' => $this->sessionPayload($session)]);
    }
}
