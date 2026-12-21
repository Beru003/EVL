<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('evl:jadikan-admin {email}', function () {
    $user = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();
    if (! $user || ! $user->is_active || ! $user->hasVerifiedEmail()) {
        $this->error('Akun terverifikasi tidak ditemukan.');

        return 1;
    }
    $user->forceFill(['role' => 'admin'])->save();
    $this->info('Peran admin berhasil ditetapkan.');

    return 0;
})->purpose('Tetapkan akun EVL terverifikasi sebagai admin');
