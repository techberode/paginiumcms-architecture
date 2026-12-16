<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Services;

use PaginiumCMS\Core\Settings\Contracts\SettingsRepositoryInterface;

/**
 * Fail-closed reader for Settings → agentPublicChat (It.103b).
 */
final class PublicChatSettings
{
    public function __construct(
        private SettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function group(): array
    {
        return $this->settings->group('agentPublicChat');
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->group()['enabled'] ?? false);
    }

    public function widgetTitle(): string
    {
        return mb_substr(trim((string) ($this->group()['widgetTitle'] ?? '')), 0, 80);
    }

    public function welcomeMessage(): string
    {
        return mb_substr(trim((string) ($this->group()['welcomeMessage'] ?? '')), 0, 400);
    }

    public function usesSharedModel(): bool
    {
        return trim((string) ($this->group()['provider'] ?? 'none')) === 'shared';
    }

    public function dailyMessageLimit(): int
    {
        return max(0, min(100000, (int) ($this->group()['dailyMessageLimit'] ?? 200)));
    }

    public function maxMessagesPerSession(): int
    {
        return max(1, min(100, (int) ($this->group()['maxMessagesPerSession'] ?? 20)));
    }

    public function allowHandoff(): bool
    {
        return (bool) ($this->group()['allowHandoffToDesk'] ?? true);
    }

    public function leadCapture(): string
    {
        $mode = trim((string) ($this->group()['leadCapture'] ?? 'none'));

        return in_array($mode, ['none', 'optional_email', 'required_email'], true) ? $mode : 'none';
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    public function faqPairs(): array
    {
        $raw = (string) ($this->group()['faq'] ?? '');
        $pairs = [];
        foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
            $line = trim((string) $line);
            if ($line === '' || !str_contains($line, '|')) {
                continue;
            }
            [$question, $answer] = array_map('trim', explode('|', $line, 2));
            if ($question === '' || $answer === '') {
                continue;
            }
            $pairs[] = [
                'q' => mb_substr($question, 0, 200),
                'a' => mb_substr($answer, 0, 800),
            ];
            if (count($pairs) >= 40) {
                break;
            }
        }

        return $pairs;
    }
}
