<?php

namespace App\Http\Controllers;

use App\Models\DocumentEvaluation;
use App\Services\DocumentRiskEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RiwayatEvaluasiController extends Controller
{
    public function index(Request $request, DocumentRiskEvaluator $evaluator): View
    {
        $evaluations = DocumentEvaluation::query()
            ->whereHas('document', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('document')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10);

        $evaluations->getCollection()->transform(function (DocumentEvaluation $evaluation) use ($evaluator) {
            $result = $evaluator->normalizeStoredResult($evaluation->result);

            return [
                'id' => $evaluation->id,
                'name' => $evaluation->document->original_name,
                'uploaded_at' => $evaluation->document->created_at,
                'score' => $result['score'],
                'category' => $result['category'],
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

        return view('evaluasi.hasil', [
            'document' => $record->document,
            'result' => $evaluator->normalizeStoredResult($record->result),
            'evaluatedAt' => $record->updated_at,
            'fromHistory' => true,
        ]);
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
