<?php

namespace App\Services\AiNewsroom\Providers;

use App\Models\AiNewsProviderConfig;
use App\Services\AiNewsroom\Contracts\AiImageProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiImageProvider implements AiImageProviderInterface
{
    public function generateImage(string $prompt, AiNewsProviderConfig $config): array
    {
        if (blank($config->api_key)) {
            throw new RuntimeException('OpenAI image API key is not configured.');
        }

        $response = Http::timeout($config->timeout_seconds)
            ->withToken($config->api_key)
            ->post('https://api.openai.com/v1/images/generations', [
                'model' => $config->model ?: 'dall-e-3',
                'prompt' => $prompt,
                'n' => 1,
                'size' => $config->image_size ?: '1792x1024',
                'quality' => $config->image_quality ?: 'standard',
                'response_format' => 'b64_json',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI Image API error: HTTP ' . $response->status());
        }

        $data = $response->json();
        $b64 = (string) ($data['data'][0]['b64_json'] ?? '');
        if ($b64 === '') {
            throw new RuntimeException('OpenAI Image API returned empty image data.');
        }

        return [
            'binary' => base64_decode($b64),
            'extension' => 'png',
            'provider_response_id' => 'oai-' . ($data['created'] ?? time()),
            'cost_usd' => 0.04000,
            'model' => $config->model ?: 'dall-e-3',
        ];
    }
}
