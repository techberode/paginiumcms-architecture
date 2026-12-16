<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Services;

use PaginiumCMS\Core\Agent\Contracts\PublicContextSource;
use PaginiumCMS\Core\Agent\Contracts\PublishedSearchIndex;
use PaginiumCMS\Core\FlatFile\Contracts\ContentRepositoryInterface;

/**
 * Published pages and articles only. Drafts, data/, and traversal paths are dropped.
 */
final class PublicContextRetriever implements PublicContextSource
{
    public function __construct(
        private PublishedSearchIndex $index,
        private ContentRepositoryInterface $content,
    ) {
    }

    /**
     * @return list<array{title: string, path: string, excerpt: string}>
     */
    public function retrieve(string $question, int $limit = 3): array
    {
        $question = trim($question);
        if ($question === '') {
            return [];
        }

        $found = [];
        foreach ($this->index->searchPublished($question, $limit) as $entry) {
            $path = str_replace('\\', '/', $entry->path);
            if (!$this->isPublicContentPath($path) || $entry->status !== 'published') {
                continue;
            }

            $excerpt = trim($entry->excerpt);
            $document = $this->content->findByPath($path);
            if ($document !== null) {
                $status = strtolower(trim((string) ($document->getFrontMatter()['status'] ?? 'published')));
                if ($status !== 'published') {
                    continue;
                }
                $body = trim(preg_replace('/\s+/u', ' ', strip_tags($document->getContent())) ?? '');
                if ($body !== '') {
                    $excerpt = mb_substr($body, 0, 600);
                }
            }

            if ($excerpt === '') {
                continue;
            }

            $found[] = [
                'title' => mb_substr(trim($entry->title), 0, 160),
                'path' => $path,
                'excerpt' => mb_substr($excerpt, 0, 600),
            ];
            if (count($found) >= $limit) {
                break;
            }
        }

        return $found;
    }

    private function isPublicContentPath(string $path): bool
    {
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, "\0")) {
            return false;
        }

        return preg_match('#^(pages|articles)/#', $path) === 1;
    }
}
