<?php

namespace App\Services;

use App\Models\DocumentEvaluation;
use App\Models\UploadedDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EvaluationProcessing
{
    public function __construct(
        private DocumentTextExtractor $extractor,
        private DocumentRiskEvaluator $evaluator,
        private AiDocumentEvaluation $ai,
    ) {}

    public function start(UploadedDocument $document, int $likelihood): void
    {
        DocumentEvaluation::updateOrCreate(
            ['uploaded_file_id' => $document->id],
            ['result' => [
                'processing_status' => 'pending',
                'progress' => 0,
                'stage' => 'Menunggu pemrosesan',
                'run_id' => (string) Str::uuid(),
                'likelihood' => $likelihood,
            ]],
        );
    }

    public function process(UploadedDocument $document): string
    {
        // Hold the database lock only while claiming the work, never during I/O.
        $claim = DB::transaction(function () use ($document) {
            $record = DocumentEvaluation::where('uploaded_file_id', $document->id)->lockForUpdate()->firstOrFail();
            $result = $record->result;
            $status = $result['processing_status'] ?? null;
            if ($status === null) {
                return ['status' => 'complete'];
            }
            if ($status === 'processing' && ($result['started_at'] ?? 0) > now()->timestamp - 300) {
                return ['status' => 'processing'];
            }
            $result['processing_status'] = 'processing';
            $result['started_at'] = now()->timestamp;
            $result['progress'] = 5;
            $result['stage'] = 'Mengambil dokumen';
            $record->update(['result' => $result]);

            return ['status' => 'claimed', 'result' => $result];
        });

        if ($claim['status'] !== 'claimed') {
            return $claim['status'];
        }

        $state = $claim['result'];
        try {
            $bytes = Storage::disk('supabase')->get($document->path);
            if ($bytes === null) {
                throw new \RuntimeException('Dokumen tidak ditemukan di penyimpanan.');
            }
            $this->advance($document, $state, 15, 'Membaca isi dokumen');
            $pages = $this->extractor->extract($bytes, $document->extension);
            $this->advance($document, $state, 35, 'Memeriksa data sensitif');
            $result = $this->evaluator->evaluate($pages, (int) $state['likelihood']);
            $this->advance($document, $state, 50, 'Memeriksa kemiripan isi');
            $result = $this->ai->enrich($result, $pages, function () use ($document, $state) {
                $this->advance($document, $state, 80, 'Menyusun rekomendasi');
            });
            $status = 'complete';
        } catch (Throwable $exception) {
            report($exception);
            $result = array_merge($state, ['processing_status' => 'failed']);
            $status = 'failed';
        }

        // A newer evaluation or a reclaimed run must never be overwritten.
        return DB::transaction(function () use ($document, $state, $result, $status) {
            $record = DocumentEvaluation::where('uploaded_file_id', $document->id)->lockForUpdate()->firstOrFail();
            $current = $record->result;
            if (($current['run_id'] ?? null) !== $state['run_id']
                || ($current['started_at'] ?? null) !== $state['started_at']) {
                return 'superseded';
            }
            $record->update(['result' => $result]);

            return $status;
        });
    }

    public function status(UploadedDocument $document): array
    {
        $result = DocumentEvaluation::where('uploaded_file_id', $document->id)->firstOrFail()->result;
        $status = $result['processing_status'] ?? 'complete';
        if ($status === 'processing' && ($result['started_at'] ?? 0) <= now()->timestamp - 300) {
            $status = 'pending';
        }

        return [
            'status' => $status,
            'progress' => $status === 'complete' ? 100 : ($result['progress'] ?? 0),
            'stage' => $status === 'complete' ? 'Evaluasi selesai' : ($result['stage'] ?? 'Menunggu pemrosesan'),
        ];
    }

    private function advance(UploadedDocument $document, array $state, int $progress, string $stage): void
    {
        DB::transaction(function () use ($document, $state, $progress, $stage) {
            $record = DocumentEvaluation::where('uploaded_file_id', $document->id)->lockForUpdate()->firstOrFail();
            $current = $record->result;
            if (($current['run_id'] ?? null) !== $state['run_id']
                || ($current['started_at'] ?? null) !== $state['started_at']
                || ($current['processing_status'] ?? null) !== 'processing') {
                return;
            }
            $record->update(['result' => array_merge($current, ['progress' => $progress, 'stage' => $stage])]);
        });
    }
}
