<section class="result-document viewer" aria-labelledby="result-document-title">
    <header class="result-document-header">
        <div>
            <h2 id="result-document-title">Pratinjau Dokumen</h2>
            <p>{{ $document->original_name }}</p>
        </div>
        <small>{{ strtoupper($document->extension) }}</small>
    </header>
    <p class="result-preview-help">Sorotan menunjukkan bagian yang perlu ditinjau.</p>
    @if ($document->extension === 'pdf')
        <div class="document-preview pdf-preview" id="pdf-preview" data-file-url="{{ $previewUrl }}" data-highlight-preview>
            <div class="document-preview-toolbar" aria-label="Navigasi halaman">
                <button class="button secondary" type="button" data-page-previous disabled aria-label="Halaman sebelumnya">←</button>
                <span data-page-position aria-live="polite">Memuat pratinjau…</span>
                <button class="button secondary" type="button" data-page-next disabled aria-label="Halaman berikutnya">→</button>
            </div>
            <div class="document-preview-stage" data-page-stage aria-live="polite"><p>Memuat pratinjau PDF…</p></div>
        </div>
    @else
        <div class="ppt-preview" id="ppt-preview" data-file-url="{{ $previewUrl }}" data-highlight-preview>
            <div class="document-preview-toolbar" aria-label="Navigasi slide">
                <button class="button secondary" type="button" data-slide-previous disabled aria-label="Slide sebelumnya">←</button>
                <span data-slide-position aria-live="polite">Memuat pratinjau…</span>
                <button class="button secondary" type="button" data-slide-next disabled aria-label="Slide berikutnya">→</button>
            </div>
            <div class="document-preview-stage ppt-preview-stage" data-slide-stage aria-live="polite"><p>Memuat pratinjau presentasi…</p></div>
        </div>
    @endif
    <p class="result-preview-legend"><span class="preview-legend-pattern"></span> Data sensitif <span class="preview-legend-context"></span> Kemiripan isi</p>
    @php
        $semanticTargets = [];
        foreach ($result['preview'] ?? [] as $page => $segments) {
            foreach ($segments as $segment) {
                if (str_starts_with($segment['type'] ?? '', 'semantik:') && mb_strlen(trim($segment['text'])) >= 8) {
                    $semanticTargets[$page][] = trim($segment['text']);
                }
            }
        }
        $highlightData = ['semantic' => $semanticTargets, 'types' => array_column($result['findings'] ?? [], 'type')];
    @endphp
    <script type="application/json" id="result-highlight-targets">@json($highlightData)</script>
    <p class="result-preview-warning" data-highlight-warning hidden>Beberapa bagian belum dapat disorot pada pratinjau. Periksa lokasi temuan pada hasil evaluasi.</p>
</section>
