<?php

namespace App\Http\Controllers;

use App\Models\DocumentEvaluation;
use App\Models\UploadedDocument;
use App\Services\DocumentRiskEvaluator;
use App\Services\AiDocumentEvaluation;
use App\Services\DocumentTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class EvaluasiDokumenController extends Controller
{
    public function simpan(Request $request, DocumentTextExtractor $extractor, DocumentRiskEvaluator $evaluator, AiDocumentEvaluation $ai): RedirectResponse
    {
        $document = $this->currentDocument($request);
        abort_unless($document, 404);
        $validated = $request->validate([
            'likelihood' => ['required', 'integer', Rule::in(array_keys(config('evaluasi.access')))],
        ]);

        try {
            $bytes = Storage::disk('supabase')->get($document->path);
            if ($bytes === null) {
                throw new \RuntimeException('Dokumen tidak ditemukan di penyimpanan.');
            }
            $pages = $extractor->extract($bytes, $document->extension);
            $result = $evaluator->evaluate($pages, (int) $validated['likelihood']);
            $result = $ai->enrich($result, $pages);
            DocumentEvaluation::updateOrCreate(
                ['uploaded_file_id' => $document->id],
                ['result' => $result],
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'evaluasi' => 'Evaluasi gagal. Pastikan dokumen berisi teks yang dapat dibaca dan layanan pemrosesan tersedia.',
            ])->withInput();
        }

        return redirect()->route('hasil');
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
