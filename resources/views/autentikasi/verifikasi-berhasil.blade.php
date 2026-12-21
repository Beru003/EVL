@extends('layouts.evl')
@section('judul', 'Email Terverifikasi')

@section('konten')
<main class="auth-form masuk-panel" id="konten-utama">
    <div>
        <small>AKSES SISTEM</small>
        <h1>Email telah terverifikasi</h1>
        <p>Alamat email Anda berhasil diverifikasi. Silakan kembali ke halaman masuk dan gunakan email serta kata sandi yang dibuat di EVL.</p>
        <p><a class="button wide" href="{{ route('masuk') }}">Kembali ke halaman masuk</a></p>
    </div>
</main>
@endsection
