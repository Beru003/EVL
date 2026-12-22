<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\DocumentEvaluation;
use App\Models\RiskParameter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        $counts = DB::query()
            ->selectSub(User::where('role', 'user')->selectRaw('count(*)'), 'users')
            ->selectSub(DocumentEvaluation::query()->selectRaw('count(*)'), 'evaluations')
            ->selectSub(RiskParameter::where('is_active', true)->selectRaw('count(*)'), 'parameters')
            ->first();

        return view('admin.index', [
            'userCount' => $counts->users,
            'evaluationCount' => $counts->evaluations,
            'activeParameters' => $counts->parameters,
            'logs' => AdminActivityLog::latest('id')->limit(10)->get(),
        ]);
    }

    public function users(Request $request): View
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;
        $users = User::query()
            ->where('role', 'user')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])
                ->orWhereRaw('LOWER(email) LIKE ?', ['%'.mb_strtolower($search).'%'])))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.users', compact('users', 'search'));
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'user', 403);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $user, $data) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->role === 'user', 403);
            $before = $locked->is_active;
            $locked->forceFill(['is_active' => (bool) $data['is_active']])->save();
            if ($before !== $locked->is_active) {
                AdminActivityLog::create([
                    'actor_id' => $request->user()->id, 'action' => 'status_pengguna',
                    'subject' => 'user:'.$locked->id,
                    'changes' => ['before' => $before, 'after' => $locked->is_active],
                ]);
            }
        });

        return back()->with('status', 'Status pengguna berhasil diperbarui.');
    }

    public function parameters(): View
    {
        return view('admin.parameters', ['parameters' => RiskParameter::orderBy('label')->get()]);
    }

    public function updateParameter(Request $request, RiskParameter $parameter): RedirectResponse
    {
        $data = $request->validate([
            'impact' => ['required', 'integer', 'between:1,5'],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $parameter, $data) {
            $all = RiskParameter::orderBy('code')->lockForUpdate()->get();
            $locked = $all->firstWhere('code', $parameter->code);
            abort_unless($locked, 404);
            if (! (bool) $data['is_active'] && ! $all->contains(fn ($item) => $item->code !== $locked->code && $item->is_active)) {
                throw ValidationException::withMessages(['is_active' => 'Minimal satu jenis risiko harus aktif.']);
            }
            $before = ['impact' => $locked->impact, 'is_active' => $locked->is_active];
            $locked->update(['impact' => (int) $data['impact'], 'is_active' => (bool) $data['is_active']]);
            $after = ['impact' => $locked->impact, 'is_active' => $locked->is_active];
            if ($before !== $after) {
                AdminActivityLog::create([
                    'actor_id' => $request->user()->id, 'action' => 'parameter_risiko',
                    'subject' => $locked->code, 'changes' => compact('before', 'after'),
                ]);
            }
        });

        return back()->with('status', 'Parameter risiko berhasil diperbarui.');
    }
}
