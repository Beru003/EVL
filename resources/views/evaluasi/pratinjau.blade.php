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
                <div
                    class="document-preview pdf-preview"
                    id="pdf-preview"
                    data-file-url="{{ route('unggah.berkas') }}"
                    aria-label="Pratinjau PDF {{ $upload['original_name'] }}"
                >
                    <div class="document-preview-toolbar" aria-label="Navigasi halaman PDF">
                        <button class="button secondary" type="button" data-page-previous disabled aria-label="Halaman sebelumnya">←</button>
                        <span data-page-position aria-live="polite">Memuat pratinjau…</span>
                        <button class="button secondary" type="button" data-page-next disabled aria-label="Halaman berikutnya">→</button>
                    </div>
                    <div class="document-preview-stage" data-page-stage aria-live="polite">
                        <p>Memuat pratinjau PDF…</p>
                    </div>
                </div>
            @else
                <div
                    class="ppt-preview"
                    id="ppt-preview"
                    data-file-url="{{ route('unggah.berkas') }}"
                    aria-label="Pratinjau slide {{ $upload['original_name'] }}"
                >
                    <div class="document-preview-toolbar" aria-label="Navigasi slide">
                        <button class="button secondary" type="button" data-slide-previous disabled aria-label="Slide sebelumnya">←</button>
                        <span data-slide-position aria-live="polite">Memuat pratinjau…</span>
                        <button class="button secondary" type="button" data-slide-next disabled aria-label="Slide berikutnya">→</button>
                    </div>
                    <div class="document-preview-stage ppt-preview-stage" data-slide-stage aria-live="polite">
                        <p>Memuat pratinjau presentasi…</p>
                    </div>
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
                        'Diunggah' => \Illuminate\Support\Carbon::parse($upload['uploaded_at'], 'UTC')->setTimezone(config('evaluasi.display_timezone'))->format('d/m/Y H:i'),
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
                    <div>
                        <dt>{{ $upload['extension'] === 'pdf' ? 'Jumlah halaman' : 'Jumlah slide' }}</dt>
                        <dd data-slide-count>Memuat…</dd>
                    </div>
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
                    Pilih rencana akses untuk menghitung risiko kebocoran.
                </p>
                <ul class="pratinjau-daftar">
                    <li><span aria-hidden="true">✓</span> Informasi pribadi</li>
                    <li><span aria-hidden="true">✓</span> Informasi keuangan sensitif</li>
                    <li><span aria-hidden="true">✓</span> Skor risiko per slide</li>
                </ul>
                <form method="POST" action="{{ route('evaluasi.simpan') }}" data-evaluation-form>
                    @csrf
                    <label for="likelihood">Rencana akses dokumen</label>
                    <select id="likelihood" name="likelihood" required class="access-select">
                        <option value="">Pilih rencana akses</option>
                        @foreach (config('evaluasi.access') as $value => $label)
                            <option value="{{ $value }}" @selected(old('likelihood') == $value)>{{ $value }} — {{ $label }}</option>
                        @endforeach
                    </select>
                    @if (config('evaluasi.ai_enabled') && config('services.openai.key'))
                        <p class="pratinjau-catatan">Analisis semantik mengirim potongan teks ke OpenAI setelah NIK, email, telepon, dan nomor kartu debit/kredit yang terdeteksi disamarkan. Informasi sensitif lain mungkin masih terdapat dalam teks.</p>
                    @endif
                    @foreach ($errors->all() as $error)
                        <p role="alert" class="hasil-catatan">{{ $error }}</p>
                    @endforeach
                    <p role="alert" class="hasil-catatan" data-evaluation-error hidden></p>
                    <button class="button wide" type="submit">Evaluasi</button>
                </form>
                <a class="button secondary wide" href="{{ route('unggah') }}">
                    ← Ganti Dokumen
                </a>
            </section>
            <p class="pratinjau-catatan">
                Tinjau dokumen sebelum menekan Evaluasi.
            </p>
        </aside>
    </div>
    <dialog class="evaluation-dialog" data-evaluation-dialog aria-labelledby="judul-proses"
        aria-describedby="pesan-proses"
        data-evaluation-process data-process-url="{{ route('evaluasi.proses') }}"
        data-status-url="{{ route('evaluasi.status') }}" data-result-url="{{ route('hasil') }}"
        data-status="pending" data-csrf="{{ csrf_token() }}">
        <h2 id="judul-proses">Memproses evaluasi</h2>
        <p>{{ $upload['original_name'] }}</p>
        <div class="evaluation-progress">
            <div class="evaluation-track">
                <progress max="100" value="0" data-process-progress aria-label="Kemajuan evaluasi"></progress>
                <span class="evaluation-fill" aria-hidden="true"></span>
            </div>
            <strong data-process-percent>0%</strong>
        </div>
        <p id="pesan-proses" role="status" aria-live="polite" data-process-message>Menyiapkan evaluasi…</p>
        <button class="button secondary" type="button" data-process-retry hidden>Coba lagi</button>
        <button class="button secondary" type="button" data-process-close hidden>Kembali ke pratinjau</button>
    </dialog>
</main>
@endsection
