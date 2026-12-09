<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uploaded_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_token')->index();
            $table->string('original_name');
            $table->string('path')->unique();
            $table->string('extension', 10);
            $table->string('mime_type', 255);
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->index(['session_token', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploaded_files');
    }
};
