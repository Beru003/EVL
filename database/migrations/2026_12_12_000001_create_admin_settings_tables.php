<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        Schema::create('risk_parameters', function (Blueprint $table) {
            $table->string('code', 30)->primary();
            $table->string('label');
            $table->unsignedSmallInteger('impact');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        $now = now();
        DB::table('risk_parameters')->insert(array_map(fn ($item) => [
            'code' => $item[0], 'label' => $item[1], 'impact' => $item[2],
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], [
            ['nik', 'NIK', 4], ['credit_card', 'Kartu kredit', 4],
            ['phone', 'Nomor telepon', 3], ['email', 'Email', 2],
        ]));
        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('subject', 100);
            $table->json('changes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('risk_parameters');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
