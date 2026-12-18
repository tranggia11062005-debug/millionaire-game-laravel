<?php
namespace App\Console\Commands;
use App\Models\User;use Illuminate\Console\Command;
class CreateAdminUser extends Command
{
 protected $signature='admin:create {email?}';protected $description='Create an administrator account or promote an existing account.';
 public function handle():int{$email=strtolower(trim((string)($this->argument('email')??$this->ask('Email'))));if(!filter_var($email,FILTER_VALIDATE_EMAIL)){$this->error('Email không hợp lệ.');return self::FAILURE;}$user=User::where('email',$email)->first();if($user){if($user->role==='ADMIN'){$this->info('Tài khoản này đã có quyền ADMIN.');return self::SUCCESS;}if(!$this->confirm('Nâng tài khoản '.$email.' lên ADMIN?'))return self::FAILURE;$user->role='ADMIN';$user->active=true;$user->save();$this->info('Đã nâng quyền. Dùng mật khẩu hiện tại để đăng nhập.');return self::SUCCESS;}$name=trim($this->ask('Tên hiển thị'));if($name===''){$this->error('Tên không được để trống.');return self::FAILURE;}$password=$this->secret('Mật khẩu admin (ít nhất 12 ký tự)');$confirmation=$this->secret('Nhập lại mật khẩu');if(strlen((string)$password)<12||$password!==$confirmation){$this->error('Mật khẩu cần tối thiểu 12 ký tự và phải khớp.');return self::FAILURE;}User::create(['name'=>$name,'email'=>$email,'password'=>$password,'role'=>'ADMIN','active'=>true]);$this->info('Đã tạo admin. Đăng nhập tại /login bằng email và mật khẩu vừa nhập.');return self::SUCCESS;}
}
