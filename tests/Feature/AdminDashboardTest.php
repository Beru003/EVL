<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\RiskParameter;
use App\Models\SemanticReference;
use App\Models\User;
use App\Services\DocumentRiskEvaluator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        ]);
        DB::purge('sqlite');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Tests require an in-memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
    }

    private function account(string $email, string $role = 'user'): User
    {
        $user = User::create(['name' => $email, 'email' => $email, 'password' => 'password123']);
        $user->forceFill(['role' => $role, 'email_verified_at' => now()])->save();

        return $user->refresh();
    }

    public function test_admin_can_manage_semantic_references(): void
    {
        $user = $this->account('user@example.com');
        $admin = $this->account('admin@example.com', 'admin');
        $this->actingAs($user)->get(route('admin.references'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.references'))->assertOk()->assertSee('Referensi Semantik');
        $this->post(route('admin.references.store'), [
            'risk_code' => 'nik', 'text' => 'Contoh identitas penduduk sintetis', 'is_active' => 1,
        ])->assertSessionHas('status');
        $reference = SemanticReference::where('text', 'Contoh identitas penduduk sintetis')->firstOrFail();
        $reference->update(['embedding' => [0.1, 0.2], 'embedding_model' => 'test']);
        $this->patch(route('admin.references.update', $reference), [
            'risk_code' => 'nik', 'text' => 'Contoh yang diubah', 'is_active' => 0,
        ])->assertSessionHas('status');
        $reference->refresh();
        $this->assertFalse($reference->is_active);
        $this->assertNull($reference->embedding);
        $this->assertNull($reference->embedding_model);
    }

    public function test_admin_navigation_hides_document_links(): void
    {
        $admin = $this->account('admin@example.com', 'admin');
        $this->actingAs($admin)->get(route('admin.index'))->assertOk()
            ->assertSee('href="'.route('unggah').'"', false)
            ->assertDontSee('Unggah Dokumen')
            ->assertDontSee('href="'.route('riwayat').'"', false);
        $this->get(route('riwayat'))->assertOk()->assertSee('Unggah Dokumen');
    }

    public function test_only_verified_active_admins_can_access_admin_routes(): void
    {
        $user = $this->account('user@example.com');
        $this->get(route('admin.index'))->assertRedirect(route('masuk'));
        $this->actingAs($user)->get(route('admin.index'))->assertForbidden();
        $this->patch(route('admin.parameters.update', 'nik'), ['impact' => 1, 'is_active' => 1])->assertForbidden();
        $admin = $this->account('admin@example.com', 'admin');
        $this->actingAs($admin)->get(route('admin.index'))->assertOk()->assertSee('Ringkasan EVL');
        $this->get(route('admin.users', ['q' => 'user@example.com']))->assertOk()->assertSee('user@example.com');
        $this->get(route('admin.parameters'))->assertOk()->assertSee('Parameter Risiko');
        $admin->forceFill(['is_active' => false])->save();
        $this->actingAs($admin->refresh())->get(route('admin.index'))->assertRedirect(route('masuk'));
        $this->assertGuest();
    }

    public function test_admin_can_disable_user_and_existing_session_is_blocked(): void
    {
        $admin = $this->account('admin@example.com', 'admin');
        $user = $this->account('user@example.com');
        $this->actingAs($admin)->patch(route('admin.users.update', $user), ['is_active' => 0])
            ->assertSessionHas('status');
        $this->assertFalse($user->refresh()->is_active);
        $this->assertDatabaseHas('admin_activity_logs', ['actor_id' => $admin->id, 'action' => 'status_pengguna']);
        $this->patch(route('admin.users.update', $admin), ['is_active' => 0])->assertForbidden();
        $this->actingAs($user)->get(route('riwayat'))->assertRedirect(route('masuk'));
        $this->assertGuest();
        $this->post(route('masuk.proses'), ['email' => $user->email, 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_parameter_changes_affect_future_evaluations_and_are_logged(): void
    {
        $admin = $this->account('admin@example.com', 'admin');
        $this->actingAs($admin)->patch(route('admin.parameters.update', 'nik'), ['impact' => 2, 'is_active' => 1])
            ->assertSessionHas('status');
        $this->assertSame(2, RiskParameter::findOrFail('nik')->impact);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'parameter_risiko', 'subject' => 'nik']);
        $evaluator = app(DocumentRiskEvaluator::class);
        $this->assertSame(24, $evaluator->evaluate([1 => '3201012301010001'], 3)['score']);
        $this->patch(route('admin.parameters.update', 'nik'), ['impact' => 2, 'is_active' => 0])->assertSessionHas('status');
        $this->assertSame(0, $evaluator->evaluate([1 => '3201012301010001'], 3)['score']);
        $this->patch(route('admin.parameters.update', 'email'), ['impact' => 6, 'is_active' => 1])
            ->assertSessionHasErrors('impact');
    }
}
