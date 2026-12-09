@extends('layouts.evl')
@section('navbar')
    @include('components.navbar')
@endsection

@section('judul', 'Pratinjau Dokumen')
@section('konten')
    <main class="pratinjau-page" id="konten-utama">
    <nav class="pratinjau-breadcrumb" aria-label="Lokasi halaman">
        <a href="{{ route('unggah') }}">
            Unggah Dokumen
        </a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Pratinjau Dokumen</span>
    </nav>
    <h1 class="sr-only">Pratinjau Dokumen</h1>
    <ol class="pratinjau-stepper" aria-label="Langkah evaluasi">
        <li><span>1</span> Unggah Dokumen</li>
        <li aria-current="step"><span>2</span> Pratinjau Dokumen</li>
        <li><span>3</span> Hasil Evaluasi</li>
    </ol>
    <div class="preview">
        <section class="viewer upload-viewer" aria-labelledby="judul-viewer">
            <h2 class="bar viewer-title" id="judul-viewer">
                <span aria-hidden="true">▤</span>
                <span>{{ $upload['original_name'] }}</span>
                <small>{{ strtoupper($upload['extension']) }}</small>
            </h2>
            @if ($upload['extension'] === 'pdf')
                <iframe
                    class="pdf-preview"
                    src="{{ route('unggah.berkas') }}"
                    title="Pratinjau {{ $upload['original_name'] }}"
                ></iframe>
            @else
                <div class="upload-file-preview">
                    <span aria-hidden="true">▤</span>
                    <h3>{{ $upload['original_name'] }}</h3>
                    <p>Berkas berhasil diunggah. Pratinjau salindia PPT/PPTX belum tersedia.</p>
                    <a class="button" href="{{ route('unggah.berkas') }}">Unduh dokumen</a>
                </div>
            @endif
        </section>
        <aside>
            <section>
                <h2>
                    Informasi Dokumen
                </h2>
                <dl>
                    @foreach ([
                        'Nama berkas' => $upload['original_name'],
                        'Format' => strtoupper($upload['extension']),
                        'Ukuran' => number_format($upload['size'] / 1024 / 1024, 2, ',', '.').' MB',
                        'Jumlah salindia' => 'Belum diproses',
                        'Diunggah' => date('d/m/Y H:i', strtotime($upload['uploaded_at'])),
                    ] as $label => $nilai)
                        <div>
                            <dt>
                                {{ $label }}
                            </dt>
                            <dd>
                                {{ $nilai }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
                <div class="pratinjau-status">
                    <strong>Siap untuk dievaluasi</strong>
                    Dokumen berhasil diunggah dan tersimpan.
                </div>
            </section>
            <section>
                <h2>
                    Evaluasi Dokumen
                </h2>
                <p>
                    Tinjau contoh deteksi informasi sensitif dan skor risiko kebocoran.
                </p>
                <ul class="pratinjau-daftar">
                    <li><span aria-hidden="true">✓</span> Informasi pribadi</li>
                    <li><span aria-hidden="true">✓</span> Informasi keuangan sensitif</li>
                    <li><span aria-hidden="true">✓</span> Skor risiko per salindia</li>
                </ul>
                <a class="button wide" href="{{ route('hasil') }}">
                    Evaluasi
                </a>
                <a class="button secondary wide" href="{{ route('unggah') }}">
                    ← Ganti Dokumen
                </a>
            </section>
            <p class="pratinjau-catatan">
                Tinjau dokumen sebelum menekan Evaluasi.
            </p>
        </aside>
    </div>
</main>
@endsection
