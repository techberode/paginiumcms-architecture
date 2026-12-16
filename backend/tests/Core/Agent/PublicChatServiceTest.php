<?php

declare(strict_types=1);

namespace PaginiumCMS\Tests\Core\Agent;

use PaginiumCMS\Core\Agent\Contracts\LlmProviderInterface;
use PaginiumCMS\Core\Agent\Contracts\PublicChatCompleter;
use PaginiumCMS\Core\Agent\Contracts\PublicContextSource;
use PaginiumCMS\Core\Agent\Contracts\PublishedSearchIndex;
use PaginiumCMS\Core\Agent\Exception\PublicChatException;
use PaginiumCMS\Core\Agent\Services\AgentLlmProviderRegistry;
use PaginiumCMS\Core\Agent\Services\AgentSettings;
use PaginiumCMS\Core\Agent\Services\PublicChatBudgetStore;
use PaginiumCMS\Core\Agent\Services\PublicChatService;
use PaginiumCMS\Core\Agent\Services\PublicChatSettings;
use PaginiumCMS\Core\Agent\Services\PublicContextRetriever;
use PaginiumCMS\Core\Agent\Services\SharedAgentPublicChatLlm;
use PaginiumCMS\Core\FlatFile\Contracts\ContentRepositoryInterface;
use PaginiumCMS\Core\FlatFile\Models\ContentIndexEntry;
use PaginiumCMS\Core\FlatFile\Models\Page;
use PaginiumCMS\Core\FlatFile\Services\FileReader;
use PaginiumCMS\Core\FlatFile\Services\FileValidator;
use PaginiumCMS\Core\FlatFile\Services\FileWriter;
use PaginiumCMS\Core\Layout\Services\WidgetCatalog;
use PaginiumCMS\Core\Settings\Contracts\SettingsRepositoryInterface;
use PaginiumCMS\Core\Settings\SettingsSchema;
use PaginiumCMS\Modules\Messages\Contracts\MessageRepositoryInterface;
use PaginiumCMS\Modules\Messages\Models\ContactMessage;
use PHPUnit\Framework\TestCase;

final class PublicChatServiceTest extends TestCase
{
    private string $baseDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->baseDir = sys_get_temp_dir() . '/pag_public_chat_' . uniqid('', true);
        mkdir($this->baseDir, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->baseDir);
        parent::tearDown();
    }

    public function testSchemaDefaultsToOff(): void
    {
        $defaults = SettingsSchema::defaults()['agentPublicChat'] ?? [];
        $this->assertFalse($defaults['enabled'] ?? true);
        $this->assertSame('none', $defaults['provider'] ?? '');
    }

    public function testDisabledDoesNotRetrieve(): void
    {
        $retriever = $this->createMock(PublicContextSource::class);
        $retriever->expects($this->never())->method('retrieve');
        $service = $this->service(['enabled' => false], $retriever);

        try {
            $service->reply('Opening hours?', 'session-1', '', '127.0.0.1');
            $this->fail('Expected disabled');
        } catch (PublicChatException $e) {
            $this->assertSame(503, $e->httpStatus);
            $this->assertSame('DISABLED', $e->errorCode);
        }
    }

    public function testExcerptAnswerDoesNotCallTheModel(): void
    {
        $retriever = $this->createMock(PublicContextSource::class);
        $retriever->method('retrieve')->willReturn([
            ['title' => 'Hours', 'path' => 'pages/hours.md', 'excerpt' => 'Open 9 to 5.'],
        ]);
        $llm = $this->createMock(PublicChatCompleter::class);
        $llm->expects($this->never())->method('complete');
        $service = $this->service(['enabled' => true, 'provider' => 'none'], $retriever, $llm);

        $result = $service->reply('When are you open?', 'session-1', '', '10.0.0.8');

        $this->assertSame('Hours: Open 9 to 5.', $result['reply']);
        $this->assertSame('pages/hours.md', $result['sources'][0]['path']);
    }

    public function testSharedModelIsCalledWithoutTools(): void
    {
        $recording = new RecordingPublicLlm();
        $agent = new AgentSettings(new ArraySettingsRepository([
            'agent' => ['enabled' => true, 'provider' => 'ollama', 'baseUrl' => 'https://cms.example/internal/llm', 'model' => 'llama'],
        ]));
        $llm = new SharedAgentPublicChatLlm($agent, (new AgentLlmProviderRegistry($agent))->withOverride($recording));
        $retriever = $this->createMock(PublicContextSource::class);
        $retriever->method('retrieve')->willReturn([]);
        $service = $this->service(['enabled' => true, 'provider' => 'shared'], $retriever, $llm);

        $result = $service->reply('Where is the office?', 'session-1', '', '10.0.0.8');

        $this->assertSame('From the model', $result['reply']);
        $this->assertSame([], $recording->tools);
    }

    public function testRetrieverKeepsPublishedPagesOnly(): void
    {
        $published = new ContentIndexEntry(
            'hours',
            'page',
            'Hours',
            'published',
            'editor',
            'pages/hours.md',
            'Index excerpt',
            [],
            '2026-01-01T00:00:00+00:00',
            '2026-01-01T00:00:00+00:00',
        );
        $draft = new ContentIndexEntry(
            'secret',
            'page',
            'Secret',
            'draft',
            'editor',
            'pages/secret.md',
            'Draft excerpt',
            [],
            '2026-01-01T00:00:00+00:00',
            '2026-01-01T00:00:00+00:00',
        );
        $private = new ContentIndexEntry(
            'leak',
            'page',
            'Leak',
            'published',
            'editor',
            'data/secrets.json',
            'Do not return',
            [],
            '2026-01-01T00:00:00+00:00',
            '2026-01-01T00:00:00+00:00',
        );

        $index = new FixedPublishedSearch([$published, $draft, $private]);

        $page = new Page();
        $page->setPath('pages/hours.md');
        $page->setContent('We are open from nine to five.');
        $page->setFrontMatter(['status' => 'published', 'title' => 'Hours']);

        $content = $this->createMock(ContentRepositoryInterface::class);
        $content->method('findByPath')->willReturnCallback(
            static fn (string $path): ?Page => $path === 'pages/hours.md' ? $page : null
        );

        $chunks = (new PublicContextRetriever($index, $content))->retrieve('hours', 3);

        $this->assertCount(1, $chunks);
        $this->assertSame('pages/hours.md', $chunks[0]['path']);
        $this->assertStringContainsString('nine to five', $chunks[0]['excerpt']);
    }

    public function testSessionLimit(): void
    {
        $retriever = $this->createMock(PublicContextSource::class);
        $retriever->method('retrieve')->willReturn([]);
        $service = $this->service([
            'enabled' => true,
            'provider' => 'none',
            'maxMessagesPerSession' => 1,
            'dailyMessageLimit' => 0,
        ], $retriever);

        $service->reply('First question', 'session-1', '', '10.1.1.1');

        $this->expectException(PublicChatException::class);
        $service->reply('Second question', 'session-1', '', '10.1.1.1');
    }

    public function testHandoffStoresTheQuestionOnTheDesk(): void
    {
        $saved = null;
        $messages = $this->createMock(MessageRepositoryInterface::class);
        $messages->expects($this->once())->method('save')->willReturnCallback(
            static function (ContactMessage $message) use (&$saved): void {
                $saved = $message;
            }
        );
        $retriever = $this->createMock(PublicContextSource::class);
        $service = $this->service(['enabled' => true, 'allowHandoffToDesk' => true, 'leadCapture' => 'none'], $retriever, null, $messages);

        $result = $service->handoff('Please call me about hours', 'session-1', '', '', '', '10.2.2.2');

        $this->assertNotSame('', $result['id']);
        $this->assertInstanceOf(ContactMessage::class, $saved);
        $this->assertSame('Please call me about hours', $saved->getMessage());
        $this->assertSame('Public site chat', $saved->getSubject());
        $this->assertSame('chat-visitor@localhost', $saved->getEmail());
    }

    public function testWidgetIsAbsentUntilEnabled(): void
    {
        $off = new WidgetCatalog(null, null, new PublicChatSettings(new ArraySettingsRepository([
            'agentPublicChat' => ['enabled' => false],
        ])));
        $this->assertSame('', $off->render(' type="ai-chat"', ''));

        $on = new WidgetCatalog(null, null, new PublicChatSettings(new ArraySettingsRepository([
            'agentPublicChat' => ['enabled' => true, 'widgetTitle' => 'Help <b>'],
        ])));
        $html = $on->render(' type="ai-chat"', '');
        $this->assertStringContainsString('data-island="ai-chat"', $html);
        $this->assertStringContainsString('Help &lt;b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    /**
     * @param array<string, mixed> $public
     */
    private function service(
        array $public,
        PublicContextSource $retriever,
        ?PublicChatCompleter $llm = null,
        ?MessageRepositoryInterface $messages = null,
    ): PublicChatService {
        $validator = new FileValidator($this->baseDir);
        $budget = new PublicChatBudgetStore(new FileReader($validator), new FileWriter($validator));
        $llm ??= $this->createMock(PublicChatCompleter::class);
        $messages ??= $this->createMock(MessageRepositoryInterface::class);

        return new PublicChatService(
            new PublicChatSettings(new ArraySettingsRepository(['agentPublicChat' => $public])),
            $retriever,
            $budget,
            $llm,
            $messages,
        );
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}

final class RecordingPublicLlm implements LlmProviderInterface
{
    /** @var list<array<string, mixed>> */
    public array $tools = [];

    public function id(): string
    {
        return 'recording';
    }

    public function complete(array $messages, array $tools, int $maxTokens): array
    {
        $this->tools = $tools;

        return ['type' => 'message', 'content' => 'From the model', 'tokens' => 3];
    }

    public function health(): array
    {
        return ['ok' => true];
    }
}

final class FixedPublishedSearch implements PublishedSearchIndex
{
    /**
     * @param list<ContentIndexEntry> $entries
     */
    public function __construct(private array $entries)
    {
    }

    public function searchPublished(string $question, int $limit): array
    {
        return array_slice($this->entries, 0, $limit);
    }
}

final class ArraySettingsRepository implements SettingsRepositoryInterface
{
    /**
     * @param array<string, array<string, mixed>> $groups
     */
    public function __construct(private array $groups)
    {
    }

    public function all(): array
    {
        return $this->groups;
    }

    public function group(string $group): array
    {
        return $this->groups[$group] ?? [];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $default;
    }

    public function setGroup(string $group, array $values): array
    {
        return $values;
    }

    public function reset(): void
    {
    }

    public function hasOverride(string $group, string $key): bool
    {
        return false;
    }
}
