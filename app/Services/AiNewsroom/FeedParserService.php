<?php

namespace App\Services\AiNewsroom;

use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class FeedParserService
{
    public function __construct(
        private readonly UrlSecurityValidator $urlValidator
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parse(string $rawBody, string $sourceType = 'rss'): array
    {
        return match ($sourceType) {
            'news_api', 'structured_feed' => $this->parseJsonFeed($rawBody),
            default => $this->parseXmlFeed($rawBody),
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parseXmlFeed(string $xmlString): array
    {
        $trimmed = trim($xmlString);
        if ($trimmed === '') {
            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($trimmed, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            throw new RuntimeException('Unable to parse XML feed.');
        }

        $items = [];

        // RSS 2.0
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $entry) {
                $url = trim((string) ($entry->link ?? ''));
                $title = $this->sanitizeText((string) ($entry->title ?? ''));
                if ($url === '' || $title === '') {
                    continue;
                }

                $items[] = $this->buildItem(
                    externalId: trim((string) ($entry->guid ?? $url)),
                    url: $url,
                    title: $title,
                    summary: $this->sanitizeText((string) ($entry->description ?? '')),
                    publishedAt: (string) ($entry->pubDate ?? ''),
                    metadata: [
                        'author' => $this->sanitizeText((string) ($entry->author ?? '')),
                    ]
                );
            }

            return $items;
        }

        // Atom 1.0
        if (isset($xml->entry)) {
            foreach ($xml->entry as $entry) {
                $url = '';
                foreach ($entry->link as $link) {
                    $rel = (string) ($link['rel'] ?? 'alternate');
                    if ($rel === 'alternate' || $url === '') {
                        $url = trim((string) ($link['href'] ?? ''));
                    }
                }
                $title = $this->sanitizeText((string) ($entry->title ?? ''));
                if ($url === '' || $title === '') {
                    continue;
                }

                $summary = (string) ($entry->summary ?? $entry->content ?? '');

                $items[] = $this->buildItem(
                    externalId: trim((string) ($entry->id ?? $url)),
                    url: $url,
                    title: $title,
                    summary: $this->sanitizeText($summary),
                    publishedAt: (string) ($entry->published ?? $entry->updated ?? ''),
                    metadata: [
                        'author' => $this->sanitizeText((string) ($entry->author->name ?? '')),
                    ]
                );
            }
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parseJsonFeed(string $jsonString): array
    {
        $decoded = json_decode($jsonString, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Unable to parse JSON feed.');
        }

        $rows = $decoded['articles'] ?? $decoded['items'] ?? $decoded['data'] ?? $decoded;
        if (! is_array($rows)) {
            return [];
        }

        $items = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $url = trim((string) ($row['url'] ?? $row['link'] ?? ''));
            $title = $this->sanitizeText((string) ($row['title'] ?? $row['headline'] ?? ''));
            if ($url === '' || $title === '') {
                continue;
            }

            $summary = (string) ($row['description'] ?? $row['summary'] ?? $row['excerpt'] ?? '');

            $items[] = $this->buildItem(
                externalId: trim((string) ($row['id'] ?? $row['guid'] ?? $url)),
                url: $url,
                title: $title,
                summary: $this->sanitizeText($summary),
                publishedAt: (string) ($row['published_at'] ?? $row['publishedAt'] ?? $row['pubDate'] ?? ''),
                metadata: [
                    'author' => $this->sanitizeText((string) ($row['author'] ?? '')),
                    'category' => $this->sanitizeText((string) ($row['category'] ?? '')),
                ]
            );
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildItem(
        string $externalId,
        string $url,
        string $title,
        string $summary,
        string $publishedAt,
        array $metadata = []
    ): array {
        $canonicalUrl = $this->urlValidator->normalizeCanonicalUrl($url);

        $parsedDate = null;
        if ($publishedAt !== '') {
            try {
                $parsedDate = Carbon::parse($publishedAt);
            } catch (\Throwable) {
                $parsedDate = null;
            }
        }

        return [
            'external_id' => Str::limit($externalId, 240, ''),
            'source_url' => $url,
            'canonical_url' => $canonicalUrl,
            'canonical_url_hash' => hash('sha256', $canonicalUrl),
            'original_headline' => Str::limit($title, 250, ''),
            'headline_hash' => hash('sha256', mb_strtolower($title)),
            'permitted_excerpt' => Str::limit($summary, 1200, '...'),
            'content_fingerprint' => hash('sha256', mb_strtolower($title . '|' . Str::limit($summary, 300, ''))),
            'source_published_at' => $parsedDate,
            'metadata' => array_filter($metadata),
        ];
    }

    protected function sanitizeText(string $raw): string
    {
        $plain = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $plain));
    }
}
