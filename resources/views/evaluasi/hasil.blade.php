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
            <p>{{ $document->original_name }} · {{ $evaluatedAt->copy()->setTimezone(config('evaluasi.display_timezone'))->format('d/m/Y H:i') }}</p>
        </div>
        @if ($fromHistory ?? false)
            <form method="POST" action="{{ route('riwayat.ulang', request()->route('evaluation')) }}">
                @csrf
                <button class="button secondary" type="submit">Evaluasi Ulang</button>
            </form>
        @else
            <a class="button secondary" href="{{ route('pratinjau') }}">Evaluasi Ulang</a>
        @endif
    </div>
    <div class="hasil-workspace">
    @include('components.result-document-preview', [
        'previewUrl' => ($fromHistory ?? false) ? route('riwayat.berkas', request()->route('evaluation')) : route('unggah.berkas'),
    ])
    <div class="result">
        <section>
            <h2>Ringkasan Risiko</h2>
            <div class="score">
                <strong>{{ $result['score'] }}<small>/{{ $result['score_max'] }}</small></strong>
                <div>
                    <p>Kategori</p>
                    <strong>{{ $result['category'] }}</strong>
                    <p>Rencana akses: {{ $result['access_label'] }}</p>
                </div>
            </div>
            <div class="risk-scale">
                <div class="risk-track" role="meter" tabindex="0" aria-label="Skor risiko" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $result['score'] }}" aria-valuetext="{{ $result['score'] }} persen, {{ $result['category'] }}" style="--risk-position: {{ $result['score'] }}%">
                    <span class="risk-marker" aria-hidden="true"></span>
                    <span class="risk-tooltip" aria-hidden="true">{{ $result['score'] }}%</span>
                </div>
                <div class="risk-labels" aria-hidden="true"><span>Rendah</span><span>Sedang</span><span>Tinggi</span></div>
            </div>
            @if (isset($result['semantic_score']))
                <p>Skor mempertimbangkan data sensitif dan kemiripan isi dokumen.</p>
            @else
                <p>Skor berdasarkan data sensitif yang ditemukan dan rencana akses dokumen.</p>
            @endif
            @if (($result['ai_status'] ?? null) === 'analysis_unavailable')
                <p role="alert" class="hasil-catatan"><strong>Analisis AI belum tersedia.</strong> Deteksi data sensitif dan skor dasar tetap ditampilkan. Rekomendasi berikut dibuat berdasarkan aturan sistem.</p>
            @endif
            <p class="hasil-catatan">Skor membantu menentukan bagian yang perlu ditinjau sebelum dokumen dibagikan.</p>
        </section>
        <div class="hasil-details">
            <section>
                <div class="hasil-section-heading">
                    <h2>Informasi Sensitif yang Ditemukan</h2>
                    <span>{{ count($result['findings']) }} jenis</span>
                </div>
                @if (count($result['findings']))
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Temuan sensitif">
                        <table>
                            <thead><tr><th>Jenis informasi</th><th>Temuan</th><th>Lokasi</th><th>Tingkat</th></tr></thead>
                            <tbody>
                            @foreach ($result['findings'] as $finding)
                                <tr>
                                    <td>{{ $finding['label'] }}</td>
                                    <td>{{ $finding['unique_count'] }}</td>
                                    <td>{{ implode(', ', $finding['pages']) }}</td>
                                    <td>
                                        @php
                                            $findingLevel = 'Tidak ada temuan';
                                            foreach (config('evaluasi.categories') as $range) {
                                                if ($finding['score'] > 0 && $finding['score'] <= $range['max']) {
                                                    $findingLevel = $range['label'];
                                                    break;
                                                }
                                            }
                                        @endphp
                                        {{ $findingLevel }}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p>Belum ditemukan data sensitif yang dikenali secara langsung. Tetap periksa dokumen sebelum membagikannya.</p>
                @endif
            </section>
            @if (isset($result['semantic_findings']))
                <section>
                    <h2>Bagian dengan Isi Serupa</h2>
                    @if (empty($result['semantic_findings']))
                        <p>Tidak ditemukan</p>
                    @else
                        <p>Bagian berikut memiliki makna yang mirip dengan contoh informasi sensitif dan perlu ditinjau.</p>
                        @foreach ($result['semantic_findings'] as $finding)
                            <p>{{ $finding['label'] }} · Halaman/slide {{ implode(', ', $finding['pages']) }}</p>
                        @endforeach
                    @endif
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
                        <li>Tinjau {{ $finding['label'] }} pada halaman/slide {{ implode(', ', $finding['pages']) }}. Samarkan atau hapus jika tidak diperlukan oleh penerima.</li>
                    @empty
                        <li>Tinjau dokumen secara manual sebelum dibagikan.</li>
                    @endforelse
                </ul>
                <p class="hasil-catatan">Saran berdasarkan temuan dokumen.
                    @if (($result['ai_status'] ?? null) === 'recommendation_unavailable')
                        Rekomendasi AI belum tersedia.
                    @endif
                </p>
                @endif
            </section>
        </div>
    </div>
    </div>
</main>
@endsection
