<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\RiskParameter;
use App\Models\SemanticReference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemanticReferenceController extends Controller
{
    public function index(): View
    {
        return view('admin.references', [
            'references' => SemanticReference::with('riskParameter')->orderBy('risk_code')->orderBy('id')->paginate(15),
            'parameters' => RiskParameter::orderBy('label')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $data) {
            $reference = SemanticReference::create($data);
            $this->log($request, $reference, 'tambah_referensi');
        });

        return back()->with('status', 'Referensi berhasil ditambahkan.');
    }

    public function update(Request $request, SemanticReference $reference): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $reference, $data) {
            $locked = SemanticReference::whereKey($reference->id)->lockForUpdate()->firstOrFail();
            if ($locked->text !== $data['text']) {
                $data['embedding'] = null;
                $data['embedding_model'] = null;
            }
            $locked->update($data);
            if ($locked->wasChanged()) {
                $this->log($request, $locked, 'ubah_referensi');
            }
        });

        return back()->with('status', 'Referensi berhasil diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'risk_code' => ['required', 'string', Rule::exists('risk_parameters', 'code')],
            'text' => ['required', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function log(Request $request, SemanticReference $reference, string $action): void
    {
        AdminActivityLog::create([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'subject' => 'referensi:'.$reference->id,
            'changes' => ['risk_code' => $reference->risk_code, 'is_active' => $reference->is_active],
        ]);
    }
}
