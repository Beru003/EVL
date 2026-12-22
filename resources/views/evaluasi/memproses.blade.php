@extends('layouts.evl')
@section('navbar')
    @include('components.navbar')
@endsection
@section('judul', 'Memproses Evaluasi')
@section('konten')
<main class="hasil-page" id="konten-utama">
    <section class="viewer" data-evaluation-process
        data-process-url="{{ $processUrl }}" data-status-url="{{ $statusUrl }}" data-result-url="{{ $resultUrl }}"
        data-status="{{ $status }}" data-csrf="{{ csrf_token() }}">
        <h1>Memproses Evaluasi</h1>
        <p>{{ $document->original_name }}</p>
        <div class="evaluation-progress">
            <div class="evaluation-track">
                <progress max="100" value="0" data-process-progress aria-label="Kemajuan evaluasi"></progress>
                <span class="evaluation-fill" aria-hidden="true"></span>
            </div>
            <strong data-process-percent>0%</strong>
        </div>
        <p role="status" aria-live="polite" data-process-message>
            {{ $status === 'failed' ? 'Evaluasi gagal diproses. Silakan coba lagi.' : 'Dokumen sedang diperiksa. Halaman hasil akan diperbarui saat siap.' }}
        </p>
        <button class="button secondary" type="button" data-process-retry @if ($status !== 'failed') hidden @endif>Coba lagi</button>
        <p><a href="{{ route('unggah') }}">← Ke halaman utama</a></p>
        <noscript>Aktifkan JavaScript untuk memproses evaluasi.</noscript>
    </section>
</main>
@endsection
