<?php

namespace App\Services\AiNewsroom\Contracts;

use App\Models\AiNewsProviderConfig;

interface AiTextProviderInterface
{
    /**
     * @return array{
     *   content: string,
     *   input_tokens: int,
     *   output_tokens: int,
     *   cost_usd: float,
     *   model: string
     * }
     */
    public function generateJson(string $systemPrompt, string $userPrompt, AiNewsProviderConfig $config): array;
}
