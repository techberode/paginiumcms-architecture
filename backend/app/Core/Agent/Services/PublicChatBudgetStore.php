<?php

declare(strict_types=1);

namespace PaginiumCMS\Core\Agent\Services;

use PaginiumCMS\Core\Agent\Exception\PublicChatException;
use PaginiumCMS\Core\FlatFile\Contracts\FileReaderInterface;
use PaginiumCMS\Core\FlatFile\Contracts\FileWriterInterface;
use PaginiumCMS\Support\JsonHelper;

/**
 * Daily and per-session counters for the public chat. No message text is stored.
 */
final class PublicChatBudgetStore
{
    public function __construct(
        private FileReaderInterface $reader,
        private FileWriterInterface $writer,
        private string $path = 'data/agent/public-chat-counters.json',
    ) {
    }

    public function consume(string $sessionId, string $ip, int $dailyLimit, int $sessionLimit): void
    {
        $state = $this->load();
        $ipKey = hash('sha256', $ip);
        $daily = $state['daily'];
        $sessionCount = $state['sessions'][$sessionId] ?? 0;
        $ipCount = $state['ips'][$ipKey] ?? 0;

        if ($dailyLimit > 0 && ($daily >= $dailyLimit || $ipCount >= $dailyLimit)) {
            throw new PublicChatException('Public chat budget exceeded', 429, 'BUDGET');
        }
        if ($sessionCount >= $sessionLimit) {
            throw new PublicChatException('Public chat session limit exceeded', 429, 'SESSION_LIMIT');
        }

        $state['daily'] = $daily + 1;
        $state['sessions'][$sessionId] = $sessionCount + 1;
        $state['ips'][$ipKey] = $ipCount + 1;
        if (count($state['sessions']) > 300) {
            $state['sessions'] = [$sessionId => $state['sessions'][$sessionId]];
        }
        if (count($state['ips']) > 300) {
            $state['ips'] = [$ipKey => $state['ips'][$ipKey]];
        }

        $this->writer->write($this->path, JsonHelper::encode($state), false);
    }

    /**
     * @return array{day: string, daily: int, sessions: array<string, int>, ips: array<string, int>}
     */
    private function load(): array
    {
        $today = gmdate('Y-m-d');
        $empty = ['day' => $today, 'daily' => 0, 'sessions' => [], 'ips' => []];
        if (!$this->reader->exists($this->path)) {
            return $empty;
        }

        try {
            $decoded = JsonHelper::decode($this->reader->read($this->path));
        } catch (\Throwable) {
            return $empty;
        }

        if (($decoded['day'] ?? '') !== $today) {
            return $empty;
        }

        return [
            'day' => $today,
            'daily' => max(0, (int) ($decoded['daily'] ?? 0)),
            'sessions' => $this->intMap($decoded['sessions'] ?? []),
            'ips' => $this->intMap($decoded['ips'] ?? []),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function intMap(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $map = [];
        foreach ($value as $key => $count) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            $map[$key] = max(0, (int) $count);
        }

        return $map;
    }
}
