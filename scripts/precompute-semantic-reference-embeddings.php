<?php

// Mengisi embedding hanya untuk teks contoh sintetis yang terdaftar.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$examples = require __DIR__.'/../database/data/semantic_references.php';
$model = config('evaluasi.embedding_model');
$client = app(App\Services\OpenAiClient::class);
$privacy = app(App\Services\DocumentPrivacyFilter::class);
$updated = 0;

foreach ($examples as $code => $texts) {
    $references = App\Models\SemanticReference::where('risk_code', $code)
        ->whereIn('text', $texts)->where('is_active', true)->get()
        ->filter(fn ($reference) => $reference->embedding_model !== $model || empty($reference->embedding));

    foreach ($references->chunk(32) as $chunk) {
        $rows = $chunk->values();
        $vectors = $client->embeddings($rows->map(fn ($row) => $privacy->redact($row->text))->all(), $model);
        foreach ($rows as $index => $row) {
            $updated += App\Models\SemanticReference::whereKey($row->id)->where('text', $row->text)->update([
                'embedding' => json_encode($vectors[$index], JSON_THROW_ON_ERROR),
                'embedding_model' => $model,
            ]);
        }
    }
}

echo "Embedding diperbarui: {$updated}\n";
