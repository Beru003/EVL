<?php

namespace App\Http\Controllers;

use App\Models\DocumentEvaluation;
use App\Models\UploadedDocument;
use App\Services\DocumentRiskEvaluator;
use App\Services\EvaluationProcessing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EvaluasiDokumenController extends Controller
{
    public function simpan(Request $request, EvaluationProcessing $processing): RedirectResponse|JsonResponse
    {
        $document = $this->currentDocument($request);
        abort_unless($document, 404);
        $validated = $request->validate([
            'likelihood' => ['required', 'integer', Rule::in(array_keys(config('evaluasi.access')))],
        ]);

        $processing->start($document, (int) $validated['likelihood']);

        if ($request->expectsJson()) {
            return response()->json(['resultUrl' => route('hasil')]);
        }

        return redirect()->route('hasil');
    }

    public function proses(Request $request, EvaluationProcessing $processing)
    {
        $document = $this->currentDocument($request);
        abort_unless($document, 404);

        return response()->json(['status' => $processing->process($document)])
            ->header('Cache-Control', 'no-store');
    }

    public function status(Request $request, EvaluationProcessing $processing)
    {
        $document = $this->currentDocument($request);
        abort_unless($document, 404);

        return response()->json($processing->status($document))->header('Cache-Control', 'no-store');
    }

    public function hasil(Request $request, DocumentRiskEvaluator $evaluator): View|RedirectResponse
    {
        $document = $this->currentDocument($request);
        if (! $document) {
            return redirect()->route('unggah');
        }
        $evaluation = DocumentEvaluation::where('uploaded_file_id', $document->id)->first();
        if (! $evaluation) {
            return redirect()->route('pratinjau');
        }

        if (isset($evaluation->result['processing_status'])) {
            return view('evaluasi.memproses', [
                'document' => $document,
                'status' => $evaluation->result['processing_status'],
                'processUrl' => route('evaluasi.proses'),
                'statusUrl' => route('evaluasi.status'),
                'resultUrl' => route('hasil'),
            ]);
        }

        return view('evaluasi.hasil', [
            'document' => $document,
            'result' => $evaluator->normalizeStoredResult($evaluation->result),
            'evaluatedAt' => $evaluation->updated_at,
        ]);
    }

    private function currentDocument(Request $request): ?UploadedDocument
    {
        $token = $request->session()->get('dokumen_unggahan_token');
        $id = $request->session()->get('dokumen_unggahan_id');

        $document = $token && $id
            ? UploadedDocument::whereKey($id)->where('session_token', $token)->first()
            : null;

        return $document && ($document->user_id === null || (int) $document->user_id === (int) $request->user()?->id)
            ? $document
            : null;
    }
}
