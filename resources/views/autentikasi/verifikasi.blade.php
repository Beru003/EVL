@extends('layouts.evl')
@section('judul', 'Verifikasi Email')

@section('konten')
<main class="auth-form masuk-panel" id="konten-utama">
    <div>
        <small>AKSES SISTEM</small>
        <h1>Periksa email Anda</h1>
        <p>Klik tautan verifikasi yang dikirim ke email Anda. Setelah berhasil, silakan masuk ke EVL.</p>
        <p>Jika email belum terlihat di kotak masuk, periksa juga folder Spam atau Promosi.</p>
        @if ($errors->any())
            <div class="auth-errors" role="alert">{{ $errors->first() }}</div>
        @endif
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="button wide" type="submit">Kirim ulang tautan</button>
        </form>
        <p><a href="{{ route('masuk') }}">Ke halaman masuk</a></p>
    </div>
</main>
@endsection
