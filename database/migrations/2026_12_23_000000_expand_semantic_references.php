<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $examples = require database_path('data/semantic_references.php');

        DB::transaction(function () use ($examples) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('LOCK TABLE semantic_references IN EXCLUSIVE MODE');
            }

            $total = DB::table('semantic_references')->count();
            foreach ($examples as $code => $texts) {
                $existing = DB::table('semantic_references')->where('risk_code', $code)->pluck('text')->all();
                $count = count($existing);
                foreach ($texts as $text) {
                    if ($total >= 100 || $count >= 25) {
                        break;
                    }
                    if (in_array($text, $existing, true)) {
                        continue;
                    }
                    DB::table('semantic_references')->insert([
                        'risk_code' => $code, 'text' => $text, 'is_active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $existing[] = $text;
                    $count++;
                    $total++;
                }
            }
        });
    }

    public function down(): void
    {
        // Referensi dapat diedit oleh admin setelah migrasi. Pertahankan data tersebut.
    }
};
