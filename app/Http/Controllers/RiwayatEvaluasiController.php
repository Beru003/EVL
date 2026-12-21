<?php

namespace App\Http\Controllers;

use App\Models\DocumentEvaluation;
use App\Services\DocumentRiskEvaluator;
use Illuminate\Http\Request;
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
}
