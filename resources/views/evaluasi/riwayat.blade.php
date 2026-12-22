@extends('layouts.evl')
@section('judul', 'Riwayat Evaluasi')
@section('konten')
<div class="history riwayat-page">
    <aside>
        <h2 class="flex items-center gap-2.5">
            <img src="{{ asset('images/LOGO%20EVL.svg') }}" alt="" width="44" height="44" class="object-contain">
            EVALUASI RISIKO
        </h2>
        <p>Sistem Evaluasi Risiko Kebocoran Informasi</p>
        <nav aria-label="Navigasi riwayat">
            <a class="riwayat-aktif" href="{{ route('riwayat') }}" aria-current="page">Riwayat Evaluasi</a>
            <p><a href="{{ route('unggah') }}">← Ke Halaman Utama</a></p>
        </nav>
        <div class="riwayat-sidebar-bawah">
            <p>{{ auth()->user()->name }}</p>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button class="button secondary" type="submit">Keluar</button>
            </form>
        </div>
    </aside>
    <main id="konten-utama">
        <p class="riwayat-lokasi">Ruang kerja / Riwayat Evaluasi</p>
        <div class="bar riwayat-judul">
            <div>
                <h1>Riwayat Evaluasi</h1>
                <p>Hasil evaluasi dokumen yang diunggah menggunakan akun Anda.</p>
            </div>
            <a class="button" href="{{ route('unggah') }}">＋ Unggah Dokumen</a>
        </div>
        <section>
            <div class="bar">
                <h2>Daftar Evaluasi</h2>
                <p>Terbaru lebih dulu</p>
            </div>
                <div class="table-scroll" role="region" aria-label="Daftar evaluasi" tabindex="0">
                    <table>
                        <caption class="sr-only">Riwayat evaluasi milik akun Anda</caption>
                        <thead>
                            <tr>
                                <th scope="col">Nama Dokumen</th>
                                <th scope="col">Tanggal Unggah</th>
                                <th scope="col">Skor Risiko</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($evaluations as $evaluation)
                                <tr>
                                    <td>{{ $evaluation['name'] }}</td>
                                    <td>{{ $evaluation['uploaded_at']->format('d/m/Y H:i') }}</td>
                                    <td>{{ $evaluation['score'] === null ? '—' : $evaluation['score'].'/100' }}</td>
                                    <td><small class="risiko-{{ strtolower($evaluation['category']) }}">{{ $evaluation['category'] }}</small></td>
                                    <td><a href="{{ route('riwayat.hasil', $evaluation['id']) }}">Lihat hasil</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">Belum ada evaluasi tersimpan untuk akun ini. Unggah dan evaluasi dokumen untuk memulai.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($evaluations->hasPages())
                    {{ $evaluations->links() }}
                @endif
        </section>
    </main>
</div>
@endsection
