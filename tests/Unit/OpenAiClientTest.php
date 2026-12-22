<?php

namespace Tests\Unit;

use App\Services\OpenAiClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class OpenAiClientTest extends TestCase
{
    public function test_embedding_and_structured_response_use_expected_endpoints(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/embeddings' => Http::response(['data' => [['embedding' => [0.2, 0.4]]]]),
            'api.openai.com/v1/responses' => Http::response([
                'output' => [['content' => [['type' => 'output_text', 'text' => '{"recommendation":"Review"}']]]],
            ]),
        ]);
        $client = new OpenAiClient;
        $this->assertSame([0.2, 0.4], $client->embedding('synthetic text', 'embedding-model'));
        $this->assertSame(['recommendation' => 'Review'], $client->structuredResponse('summary', 'response-model', ['type' => 'object']));
        Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.com/v1/responses' && $request['store'] === false);
        Http::assertSentCount(2);
    }

    public function test_errors_do_not_include_response_body(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('private text', 403)]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Permintaan OpenAI gagal (HTTP 403).');
        (new OpenAiClient)->embedding('synthetic text', 'embedding-model');
    }
}
