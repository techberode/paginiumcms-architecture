<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Services;

use PaginiumCMS\Core\Agent\Contracts\PublicChatCompleter;

/**
 * Read-only completion through the existing CMS assistant. Tools are never sent.
 */
final class SharedAgentPublicChatLlm implements PublicChatCompleter
{
    public function __construct(
        private AgentSettings $agent,
        private AgentLlmProviderRegistry $providers,
    ) {
    }

    public function complete(string $system, string $user, int $maxTokens): ?string
    {
        if (!$this->agent->isActive()) {
            return null;
        }

        $result = $this->providers->resolve()->complete(
            [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            [],
            max(32, min(400, $maxTokens)),
        );

        if ($result['type'] !== 'message') {
            return null;
        }

        $text = trim((string) ($result['content'] ?? ''));

        return $text === '' ? null : mb_substr($text, 0, 2000);
    }
}
