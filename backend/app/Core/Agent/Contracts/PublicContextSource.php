<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Contracts;

interface PublicContextSource
{
    /**
     * @return list<array{title: string, path: string, excerpt: string}>
     */
    public function retrieve(string $question, int $limit = 3): array;
}
