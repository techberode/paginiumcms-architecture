<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Contracts;

interface PublicChatCompleter
{
    public function complete(string $system, string $user, int $maxTokens): ?string;
}
