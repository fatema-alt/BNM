<?php

namespace App\Services\AiNewsroom\Contracts;

use App\Models\AiNewsProviderConfig;

interface AiImageProviderInterface
{
    /**
     * @return array{
     *   binary: string,
     *   extension: string,
     *   provider_response_id: string,
     *   cost_usd: float,
     *   model: string
     * }
     */
    public function generateImage(string $prompt, AiNewsProviderConfig $config): array;
}
