<?php

namespace App\Services\AiNewsroom\Providers;

use App\Models\AiNewsProviderConfig;
use App\Services\AiNewsroom\Contracts\AiImageProviderInterface;

class MockImageProvider implements AiImageProviderInterface
{
    public function generateImage(string $prompt, AiNewsProviderConfig $config): array
    {
        $label = htmlspecialchars(mb_substr($prompt, 0, 56), ENT_QUOTES, 'UTF-8');
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 675" width="1200" height="675">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#064E3B"/>
      <stop offset="100%" stop-color="#0F172A"/>
    </linearGradient>
  </defs>
  <rect width="1200" height="675" fill="url(#bg)"/>
  <circle cx="960" cy="180" r="95" fill="#DC2626" opacity="0.85"/>
  <rect x="80" y="420" width="680" height="14" rx="7" fill="#A7F3D0" opacity="0.7"/>
  <rect x="80" y="455" width="460" height="12" rx="6" fill="#E2E8F0" opacity="0.45"/>
  <text x="80" y="560" font-family="sans-serif" font-size="22" font-weight="700" fill="#FFFFFF">AI Editorial Illustration · Bangladesh News Media</text>
  <text x="80" y="595" font-family="sans-serif" font-size="16" fill="#A7F3D0">{$label}</text>
</svg>
SVG;

        return [
            'binary' => $svg,
            'extension' => 'svg',
            'provider_response_id' => 'mock-img-' . uniqid(),
            'cost_usd' => 0.00100,
            'model' => $config->model ?: 'mock-editorial-svg',
        ];
    }
}
