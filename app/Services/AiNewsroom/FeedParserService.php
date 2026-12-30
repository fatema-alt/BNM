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
                        'source_name' => $this->sanitizeText((string) ($entry->source ?? '')),
                        'image_url' => $this->extractXmlImageUrl($entry),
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
                        'image_url' => $this->extractXmlImageUrl($entry),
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

        $rows = $decoded['articles']
            ?? $decoded['results']
            ?? $decoded['items']
            ?? $decoded['data']
            ?? $decoded['news']
            ?? $decoded;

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

            $summary = (string) ($row['description'] ?? $row['summary'] ?? $row['snippet'] ?? $row['excerpt'] ?? '');
            $content = $this->sanitizeText((string) ($row['content'] ?? $row['full_text'] ?? ''));

            $author = $row['author'] ?? $row['creator'] ?? '';
            if (is_array($author)) {
                $author = implode(', ', array_filter(array_map('strval', $author)));
            }

            $category = $row['category'] ?? '';
            if (is_array($category)) {
                $category = implode(', ', array_filter(array_map('strval', $category)));
            }

            $sourceName = '';
            if (isset($row['source']) && is_array($row['source'])) {
                $sourceName = (string) ($row['source']['name'] ?? $row['source']['title'] ?? '');
            } else {
                $sourceName = (string) ($row['source_name'] ?? $row['source_id'] ?? '');
            }

            $imageUrl = trim((string) ($row['image_url'] ?? $row['urlToImage'] ?? $row['image'] ?? $row['thumbnail'] ?? ''));
            if (
                $imageUrl !== ''
                && (
                    ! filter_var($imageUrl, FILTER_VALIDATE_URL)
                    || str_contains($imageUrl, 'https//')
                    || str_contains($imageUrl, 'http//')
                )
            ) {
                $imageUrl = '';
            }

            $items[] = $this->buildItem(
                externalId: trim((string) ($row['article_id'] ?? $row['id'] ?? $row['uuid'] ?? $row['guid'] ?? $url)),
                url: $url,
                title: $title,
                summary: $this->sanitizeText($summary !== '' ? $summary : $content),
                publishedAt: (string) ($row['published_at'] ?? $row['publishedAt'] ?? $row['pubDate'] ?? $row['date'] ?? ''),
                metadata: [
                    'author' => $this->sanitizeText((string) $author),
                    'category' => $this->sanitizeText((string) $category),
                    'source_name' => $this->sanitizeText($sourceName),
                    'image_url' => $imageUrl,
                    'content' => $content !== '' ? Str::limit($content, 4000, '...') : '',
                ]
            );
        }

        return $items;
    }

    protected function extractXmlImageUrl(\SimpleXMLElement $entry): string
    {
        if (isset($entry->enclosure)) {
            $attrs = $entry->enclosure->attributes();
            $type = strtolower((string) ($attrs->type ?? 'image/'));
            $url = trim((string) ($attrs->url ?? ''));
            if ($url !== '' && (str_starts_with($type, 'image/') || preg_match('/\.(jpe?g|png|webp|gif)(\?|$)/i', $url))) {
                return $url;
            }
        }

        foreach (['http://search.yahoo.com/mrss/', 'https://search.yahoo.com/mrss/'] as $ns) {
            $media = $entry->children($ns);
            if (isset($media->content)) {
                $url = trim((string) ($media->content->attributes()->url ?? ''));
                if ($url !== '') {
                    return $url;
                }
            }
            if (isset($media->thumbnail)) {
                $url = trim((string) ($media->thumbnail->attributes()->url ?? ''));
                if ($url !== '') {
                    return $url;
                }
            }
        }

        return '';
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
