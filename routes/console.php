<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('store:admin {email}', function () {
    $data = ['email'=>strtolower($this->argument('email')), 'name'=>$this->ask('Nama admin'), 'password'=>$this->secret('Kata sandi baru')];
    Validator::make($data,['email'=>'required|email|unique:users,email','name'=>'required|max:120','password'=>['required','string','min:12', function ($attribute, $value, $fail) {
        if (is_string($value) && strlen($value) > 72) $fail('Kata sandi maksimal 72 byte.');
    }]])->validate();
    $user = new User($data);
    $user->is_admin = true;
    $user->save();
    $this->info('Akun admin dibuat.');
});
