@extends('layouts.evl')
@section('navbar')
    @include('components.navbar')
@endsection
@section('judul', 'Hasil Evaluasi')
@section('konten')
<main class="hasil-page" id="konten-utama">
    <div class="bar">
        <div>
            @if ($fromHistory ?? false)
                <a href="{{ route('riwayat') }}">← Kembali ke Riwayat</a>
            @else
                <a href="{{ route('pratinjau') }}">← Kembali ke Pratinjau</a>
            @endif
            <h1>Hasil Evaluasi</h1>
            <p>{{ $document->original_name }} · {{ $evaluatedAt->format('d/m/Y H:i') }}</p>
        </div>
        <a class="button secondary" href="{{ route('unggah') }}">Unggah Dokumen Baru</a>
    </div>
    <div class="result">
        <section>
            <h2>Ringkasan Risiko</h2>
            <div class="score">
                <strong>{{ $result['score'] }}<small>/{{ $result['score_max'] }}</small></strong>
                <div>
                    <p>Kategori</p>
                    <strong>{{ $result['category'] }}</strong>
                    <p>Rencana akses {{ $result['likelihood'] }} — {{ $result['access_label'] }}</p>
                </div>
            </div>
            @if (isset($result['semantic_score']))
                <p>Skor regex {{ $result['regex_score'] }} + skor semantik {{ $result['semantic_score'] }}, dibatasi maksimum {{ $result['score_max'] }}.</p>
            @else
                <p>Skor tertinggi jenis regex. Skor dasar {{ $result['raw_score'] }}/{{ $result['raw_max'] }} dikonversi ke skala {{ $result['score_max'] }}.</p>
            @endif
            @if (($result['ai_status'] ?? null) === 'analysis_unavailable')
                <p role="alert" class="hasil-catatan">Analisis semantik belum selesai. Skor ini hanya mencakup regex dan belum lengkap.</p>
            @endif
            <p class="hasil-catatan">Aturan prototipe untuk demonstrasi. Bobot dan ambang masih memerlukan validasi.</p>
        </section>
        <div>
            <section>
                <h2>Informasi Sensitif yang Ditemukan</h2>
                @if (count($result['findings']))
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Temuan sensitif">
                        <table>
                            <thead><tr><th>Jenis</th><th>Unik</th><th>Halaman / salindia</th><th>Dampak</th><th>Skor /{{ $result['score_max'] }}</th></tr></thead>
                            <tbody>
                            @foreach ($result['findings'] as $finding)
                                <tr>
                                    <td>{{ $finding['label'] }}</td>
                                    <td>{{ $finding['unique_count'] }}</td>
                                    <td>{{ implode(', ', $finding['pages']) }}</td>
                                    <td>{{ $finding['impact'] }}</td>
                                    <td>{{ $finding['score'] }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p>Belum ditemukan pola yang cocok dengan aturan regex. Pemeriksaan manual tetap diperlukan.</p>
                @endif
            </section>
            @if (isset($result['semantic_findings']))
                <section>
                    <h2>Temuan Semantik</h2>
                    <p>Ambang cosine {{ number_format($result['semantic_threshold'], 2, ',', '.') }}. Kemiripan menunjukkan konteks yang perlu ditinjau.</p>
                    @forelse ($result['semantic_findings'] as $finding)
                        <p>{{ $finding['label'] }} · Kemiripan {{ number_format($finding['similarity'], 4, ',', '.') }} · Halaman {{ implode(', ', $finding['pages']) }} · Skor {{ $finding['score'] }}</p>
                    @empty
                        <p>Tidak ada referensi yang mencapai ambang.</p>
                    @endforelse
                </section>
            @endif
            @if (count($result['preview']))
                <section>
                    <h2>Teks Tersorot</h2>
                    <p>Hasil ekstraksi teks per halaman atau salindia. Temuan disamarkan.</p>
                    @foreach ($result['preview'] as $page => $segments)
                        <details class="text-preview">
                            <summary>Halaman / salindia {{ $page }}</summary>
                            <p>@foreach ($segments as $segment)
                                @if (isset($segment['type']))
                                    <mark title="{{ $segment['type'] }}">{{ $segment['text'] }}</mark>
                                @else
                                    {{ $segment['text'] }}
                                @endif
                            @endforeach</p>
                        </details>
                    @endforeach
                </section>
            @endif
            <section>
                <h2>Rekomendasi Evaluasi</h2>
                @if (isset($result['ai_recommendation']))
                    <p>{{ $result['ai_recommendation']['summary'] }}</p>
                    <ul class="hasil-rekomendasi">
                        @foreach ($result['ai_recommendation']['recommendations'] as $recommendation)
                            <li>{{ $recommendation }}</li>
                        @endforeach
                    </ul>
                    <p class="hasil-catatan">Rekomendasi AI perlu ditinjau sebelum dokumen dibagikan.</p>
                @else
                <ul class="hasil-rekomendasi">
                    @forelse ($result['findings'] as $finding)
                        <li>Tinjau {{ $finding['label'] }} pada halaman atau salindia {{ implode(', ', $finding['pages']) }}. Samarkan atau hapus jika tidak diperlukan oleh penerima.</li>
                    @empty
                        <li>Tinjau dokumen secara manual sebelum dibagikan.</li>
                    @endforelse
                </ul>
                <p class="hasil-catatan">Rekomendasi berbasis aturan.
                    @if (($result['ai_status'] ?? null) === 'recommendation_unavailable')
                        Rekomendasi AI belum tersedia.
                    @endif
                </p>
                @endif
            </section>
        </div>
    </div>
</main>
@endsection
