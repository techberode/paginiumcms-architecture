<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Contracts;

use PaginiumCMS\Core\FlatFile\Models\ContentIndexEntry;

interface PublishedSearchIndex
{
    /**
     * @return list<ContentIndexEntry>
     */
    public function searchPublished(string $question, int $limit): array;
}
