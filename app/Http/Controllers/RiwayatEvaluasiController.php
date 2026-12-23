<?php

namespace App\Http\Controllers;

use App\Models\DocumentEvaluation;
use App\Services\DocumentRiskEvaluator;
use App\Services\EvaluationProcessing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RiwayatEvaluasiController extends Controller
{
    public function index(Request $request, DocumentRiskEvaluator $evaluator): View
    {
        $evaluations = DocumentEvaluation::query()
            ->join('uploaded_files', 'uploaded_files.id', '=', 'document_evaluations.uploaded_file_id')
            ->where('uploaded_files.user_id', $request->user()->id)
            ->select('document_evaluations.*', 'uploaded_files.original_name as document_name', 'uploaded_files.created_at as document_uploaded_at')
            ->orderByDesc('document_evaluations.updated_at')
            ->orderByDesc('document_evaluations.id')
            ->paginate(10);

        $evaluations->getCollection()->transform(function (DocumentEvaluation $evaluation) use ($evaluator) {
            $result = $evaluation->result;
            if (! isset($result['processing_status'])) {
                $result = $evaluator->normalizeStoredResult($result);
            }

            return [
                'id' => $evaluation->id,
                'name' => $evaluation->document_name,
                'uploaded_at' => \Illuminate\Support\Carbon::parse($evaluation->document_uploaded_at, 'UTC')
                    ->setTimezone(config('evaluasi.display_timezone')),
                'score' => $result['score'] ?? null,
                'category' => isset($result['processing_status'])
                    ? ($result['processing_status'] === 'failed' ? 'Gagal diproses' : 'Sedang diproses')
                    : $result['category'],
            ];
        });

        return view('evaluasi.riwayat', compact('evaluations'));
    }

    public function show(Request $request, int $evaluation, DocumentRiskEvaluator $evaluator): View
    {
        $record = DocumentEvaluation::query()
            ->whereHas('document', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('document')
            ->findOrFail($evaluation);

        if (isset($record->result['processing_status'])) {
            return view('evaluasi.memproses', [
                'document' => $record->document,
                'status' => $record->result['processing_status'],
                'processUrl' => route('riwayat.proses', $record->id),
                'statusUrl' => route('riwayat.status', $record->id),
                'resultUrl' => route('riwayat.hasil', $record->id),
            ]);
        }

        return view('evaluasi.hasil', [
            'document' => $record->document,
            'result' => $evaluator->normalizeStoredResult($record->result),
            'evaluatedAt' => $record->updated_at,
            'fromHistory' => true,
        ]);
    }

    public function proses(Request $request, int $evaluation, EvaluationProcessing $processing)
    {
        $record = DocumentEvaluation::query()
            ->whereHas('document', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('document')
            ->findOrFail($evaluation);

        return response()->json(['status' => $processing->process($record->document)])
            ->header('Cache-Control', 'no-store');
    }

    public function status(Request $request, int $evaluation, EvaluationProcessing $processing)
    {
        $record = DocumentEvaluation::query()
            ->whereHas('document', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('document')
            ->findOrFail($evaluation);

        return response()->json($processing->status($record->document))->header('Cache-Control', 'no-store');
    }

    public function berkas(Request $request, int $evaluation)
    {
        $record = DocumentEvaluation::query()
            ->whereHas('document', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('document')
            ->findOrFail($evaluation);
        $document = $record->document;
        $contentType = match ($document->extension) {
            'pdf' => 'application/pdf',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            default => abort(404),
        };

        return Storage::disk('supabase')->response($document->path, $document->original_name, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $document->extension === 'pdf' ? 'inline' : 'attachment');
    }

    public function ulang(Request $request, int $evaluation)
    {
        $record = DocumentEvaluation::query()
            ->whereHas('document', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('document')
            ->findOrFail($evaluation);
        $request->session()->put([
            'dokumen_unggahan_id' => $record->document->id,
            'dokumen_unggahan_token' => $record->document->session_token,
        ]);

        return redirect()->route('pratinjau');
    }
}
