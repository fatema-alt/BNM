<?php

namespace App\Services\AiNewsroom\Providers;

use App\Models\AiNewsProviderConfig;
use App\Services\AiNewsroom\Contracts\AiTextProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiTextProvider implements AiTextProviderInterface
{
    public function generateJson(string $systemPrompt, string $userPrompt, AiNewsProviderConfig $config): array
    {
        if (blank($config->api_key)) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            urlencode($config->model),
            urlencode($config->api_key)
        );

        $attempts = max(1, (int) $config->retry_limit);
        $response = null;

        for ($i = 1; $i <= $attempts; $i++) {
            $response = Http::timeout($config->timeout_seconds)
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
                    ],
                    'generationConfig' => [
                        'temperature' => $config->temperature,
                        'maxOutputTokens' => $config->max_tokens,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if ($response->successful()) {
                break;
            }

            if (! in_array($response->status(), [429, 500, 502, 503, 504], true) || $i === $attempts) {
                break;
            }

            sleep($i * 2);
        }

        if (! $response || ! $response->successful()) {
            $status = $response ? $response->status() : 'unknown';
            throw new RuntimeException('Gemini API error: HTTP ' . $status);
        }

        $data = $response->json();
        $content = (string) ($data['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $inputTokens = (int) ($data['usageMetadata']['promptTokenCount'] ?? 0);
        $outputTokens = (int) ($data['usageMetadata']['candidatesTokenCount'] ?? 0);

        return [
            'content' => $content,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_usd' => round(($inputTokens * 0.0000001) + ($outputTokens * 0.0000004), 5),
            'model' => $config->model,
        ];
    }
}
