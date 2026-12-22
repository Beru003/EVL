<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Keep the existing code, weight and historical references intact.
        DB::table('risk_parameters')->where('code', 'credit_card')
            ->update(['label' => 'Kartu pembayaran (debit/kredit)', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('risk_parameters')->where('code', 'credit_card')
            ->update(['label' => 'Kartu kredit', 'updated_at' => now()]);
    }
};
