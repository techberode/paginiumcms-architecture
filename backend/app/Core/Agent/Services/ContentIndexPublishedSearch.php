<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Services;

use PaginiumCMS\Core\Agent\Contracts\PublishedSearchIndex;
use PaginiumCMS\Core\FlatFile\Services\ContentIndexService;

final class ContentIndexPublishedSearch implements PublishedSearchIndex
{
    public function __construct(
        private ContentIndexService $index,
    ) {
    }

    public function searchPublished(string $question, int $limit): array
    {
        $rows = [];
        foreach ($this->index->search($question, null, $limit, true) as $entry) {
            $rows[] = $entry;
        }

        return $rows;
    }
}
