<?php

namespace App\Services\AiNewsroom\Providers;

use App\Models\AiNewsProviderConfig;
use App\Services\AiNewsroom\Contracts\AiTextProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiTextProvider implements AiTextProviderInterface
{
    public function generateJson(string $systemPrompt, string $userPrompt, AiNewsProviderConfig $config): array
    {
        if (blank($config->api_key)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $response = Http::timeout($config->timeout_seconds)
            ->withToken($config->api_key)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $config->model,
                'temperature' => $config->temperature,
                'max_tokens' => $config->max_tokens,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI API error: HTTP ' . $response->status());
        }

        $data = $response->json();
        $content = (string) ($data['choices'][0]['message']['content'] ?? '');
        $inputTokens = (int) ($data['usage']['prompt_tokens'] ?? 0);
        $outputTokens = (int) ($data['usage']['completion_tokens'] ?? 0);

        return [
            'content' => $content,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_usd' => round(($inputTokens * 0.00000015) + ($outputTokens * 0.0000006), 5),
            'model' => $config->model,
        ];
    }
}
