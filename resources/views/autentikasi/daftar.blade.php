@extends('layouts.evl')
@section('judul', 'Daftar')

@section('konten')
<main class="auth halaman-masuk halaman-daftar" id="konten-utama">
    <div class="masuk-identitas order-2">
        <a class="brand inline-flex items-center gap-2.5" href="{{ route('unggah') }}">
            <img src="{{ asset('images/LOGO%20EVL.svg') }}" alt="" width="44" height="44" class="object-contain">
            EVALUASI RISIKO
        </a>
        <div class="masuk-pesan">
            <div class="masuk-ilustrasi" aria-hidden="true">
                <div class="masuk-perisai">
                    <img src="{{ asset('images/LOGO.svg') }}" alt="" width="110" height="110" class="object-contain">
                </div>
                <small class="masuk-privasi">Informasi terlindungi</small>
            </div>
            <p class="masuk-slogan">Kenali risikonya.<br>Lindungi informasinya.</p>
            <p>Evaluasi dokumen sebelum dibagikan. Temukan informasi sensitif dan ambil langkah perlindungan yang tepat.</p>
            <ul class="masuk-fitur">
                <li>Deteksi informasi sensitif</li>
                <li>Evaluasi berbasis risiko</li>
            </ul>
        </div>
        <p class="masuk-kredit">Sistem Evaluasi Risiko Kebocoran Informasi</p>
    </div>
    <section class="auth-form masuk-panel" aria-labelledby="judul-daftar">
        <div>
            <small>AKSES SISTEM</small>
            <h1 id="judul-daftar">Buat Akun Baru</h1>
            <p>Daftar untuk memulai evaluasi risiko kebocoran informasi dan melindungi dokumen Anda.</p>
            @include('components.auth-messages')
            <form method="POST" action="{{ route('daftar.proses') }}" class="daftar-kolom">
                @csrf
                <label>
                    Nama pengguna
                    <input id="nama-daftar" name="name" type="text" autocomplete="name" placeholder="Masukkan nama pengguna" value="{{ old('name') }}" required>
                </label>
                <label>
                    Alamat email
                    <input id="email-daftar" name="email" type="email" autocomplete="email" placeholder="Masukkan alamat email Anda" value="{{ old('email') }}" required>
                </label>
                <div class="password-control">
                    <label for="password-daftar">Kata sandi</label>
                    <x-password-field id="password-daftar" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required />
                </div>
                <div class="password-control">
                    <label for="password-konfirmasi">Konfirmasi kata sandi</label>
                    <x-password-field id="password-konfirmasi" name="password_confirmation" autocomplete="new-password" placeholder="Masukkan kembali kata sandi" required />
                </div>
                <button class="button wide" type="submit">Daftar →</button>
            </form>
            <p><a class="button secondary wide" href="{{ route('google.redirect') }}">Lanjutkan dengan Google</a></p>
            <p><a href="{{ route('masuk') }}">Sudah punya akun? Masuk</a></p>
        </div>
    </section>
</main>
@endsection
