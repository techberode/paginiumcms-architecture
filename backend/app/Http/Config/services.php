<?php

declare(strict_types=1);

use PaginiumCMS\Core\Admin\Services\AdminCountsService;
use PaginiumCMS\Core\Admin\Services\GettingStartedStatusService;
use PaginiumCMS\Core\Admin\Services\ContentStorageStatsService;
use PaginiumCMS\Core\Analytics\Contracts\ReporterInterface;
use PaginiumCMS\Core\Blueprint\Services\BlueprintRepository;
use PaginiumCMS\Core\Blueprint\Services\DynamicValidator;
use PaginiumCMS\Core\Backup\Contracts\BackupInterface;
use PaginiumCMS\Core\Analytics\Contracts\TrackerInterface;
use PaginiumCMS\Core\Analytics\Middleware\AnalyticsMiddleware;
use PaginiumCMS\Core\Analytics\Services\AnalyticsManager;
use PaginiumCMS\Core\Analytics\Services\AnalyticsRetentionService;
use PaginiumCMS\Core\Analytics\Services\GeoIPService;
use PaginiumCMS\Core\Analytics\Services\RealtimeTracker;
use PaginiumCMS\Core\Analytics\Services\Reporter;
use PaginiumCMS\Core\Analytics\Services\Tracker;
use PaginiumCMS\Core\Health\Services\HealthCheckManager;
use PaginiumCMS\Core\Health\Services\Checkers\CacheChecker;
use PaginiumCMS\Core\Health\Services\Checkers\SecurityChecker;
use PaginiumCMS\Core\Health\Services\Checkers\QueryIndexChecker;
use PaginiumCMS\Core\Health\Services\Checkers\StorageChecker;
use PaginiumCMS\Core\Health\Services\Checkers\SystemChecker;
use PaginiumCMS\Core\HybridEngine\QueryIndex\Commands\QueryIndexRebuildCommand;
use PaginiumCMS\Core\HybridEngine\QueryIndex\Commands\QueryIndexStatusCommand;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexAdminService;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexFailureHandler;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexRuntimeWatch;
use PaginiumCMS\Http\Middleware\QueryIndexWatchMiddleware;
use PaginiumCMS\Http\Controllers\Admin\QueryIndexController;
use PaginiumCMS\Core\AuditTrail\Services\AuditTrailService;
use PaginiumCMS\Core\Monitoring\Services\MonitoringReportScheduler;
use PaginiumCMS\Core\Monitoring\Services\MonitoringScheduler;
use PaginiumCMS\Core\Monitoring\Services\SchedulerStateStore;
use PaginiumCMS\Core\Notification\NotificationService;
use PaginiumCMS\Core\Notification\Services\IncidentNotifier;
use PaginiumCMS\Core\Notification\Services\NotificationFactory;
use PaginiumCMS\Core\Cache\CacheDriverFactory;
use PaginiumCMS\Core\Cache\CacheManager;
use PaginiumCMS\Core\Cache\Services\CacheCapabilityProbe;
use PaginiumCMS\Core\Cache\AdminOverviewCacheService;
use PaginiumCMS\Core\Cache\ContentCacheService;
use PaginiumCMS\Core\Cache\AdminOverviewCacheWarmer;
use PaginiumCMS\Core\Cache\Commands\PurgeContentCacheCommand;
use PaginiumCMS\Core\Cache\Commands\WarmAdminOverviewCacheCommand;
use PaginiumCMS\Core\Cache\Services\CacheAdminService;
use PaginiumCMS\Core\FlatFile\Commands\ContentDiagnoseCommand;
use PaginiumCMS\Core\FlatFile\Commands\ContentVerifyMediaCommand;
use PaginiumCMS\Core\FlatFile\Services\ContentMediaIntegrityService;
use PaginiumCMS\Core\FlatFile\Services\ContentMediaReferenceExtractor;
use PaginiumCMS\Core\FlatFile\Services\ContentMediaReferenceRewriter;
use PaginiumCMS\Core\FlatFile\Commands\ContentExportCommand;
use PaginiumCMS\Core\FlatFile\Commands\ContentImportCommand;
use PaginiumCMS\Core\FlatFile\Commands\ContentLocaleMigrateCommand;
use PaginiumCMS\Core\CodeEditor\Services\CodeEditorManager;
use PaginiumCMS\Core\CodeEditor\Services\CodeEditorLogger;
use PaginiumCMS\Core\CodePolicy\Contracts\CodePolicyEngineInterface;
use PaginiumCMS\Core\CodePolicy\Services\CodePolicyEngine;
use PaginiumCMS\Core\CodePolicy\Services\SecurityScanner;
use PaginiumCMS\Core\CodePolicy\Services\ShortcodeDefinitionPolicy;
use PaginiumCMS\Core\CodePolicy\Services\UntrustedMarkupScanner;
use PaginiumCMS\Core\CodePolicy\Services\UntrustedPolicyScanner;
use PaginiumCMS\Core\Layout\Services\ShortcodeDefinitionManager;
use PaginiumCMS\Core\Layout\Services\ShortcodeCatalogSeeder;
use PaginiumCMS\Core\Layout\Services\LatestPublishedArticlesProvider;
use PaginiumCMS\Core\Forms\Services\FormDefinitionPolicy;
use PaginiumCMS\Core\Forms\Services\FormDefinitionRepository;
use PaginiumCMS\Core\Forms\Services\FormEmbedRenderer;
use PaginiumCMS\Core\Forms\Services\PublicFormService;
use PaginiumCMS\Core\Layout\Services\ShortcodeExpanderService;
use PaginiumCMS\Core\Layout\Services\ShortcodeRegistry;
use PaginiumCMS\Core\Layout\Services\WidgetCatalog;
use PaginiumCMS\Core\Layout\Services\WidgetDefinitionPolicy;
use PaginiumCMS\Core\Layout\Services\WidgetDefinitionRepository;
use PaginiumCMS\Core\Snippets\Services\SnippetCatalogSeeder;
use PaginiumCMS\Core\Snippets\Services\SnippetInvalidationService;
use PaginiumCMS\Core\Snippets\Services\SnippetReferenceScanner;
use PaginiumCMS\Core\Snippets\Services\SnippetRegistry;
use PaginiumCMS\Core\Snippets\Services\SnippetRepository;
use PaginiumCMS\Core\CodeEditor\Services\SyntaxChecker;
use PaginiumCMS\Core\CodeEditor\Services\FileBackup;
use PaginiumCMS\Core\CodeEditor\Services\DiffGenerator;
use PaginiumCMS\Core\Config\ConfigManager;
use PaginiumCMS\Core\Developer\DeveloperMode;
use PaginiumCMS\Core\Developer\DeveloperModeGate;
use PaginiumCMS\Core\Developer\DevTokenGenerator;
use PaginiumCMS\Core\Developer\DevTokenRegistry;
use PaginiumCMS\Core\Developer\Services\DeveloperLogger;
use PaginiumCMS\Core\Event\EventDispatcher;
use PaginiumCMS\Core\I18n\Contracts\TranslationFileManagerInterface;
use PaginiumCMS\Core\I18n\Services\LocaleScaffoldService;
use PaginiumCMS\Core\I18n\Services\RuntimeI18nOverridesService;
use PaginiumCMS\Core\I18n\Services\SupportedLocalesRegistry;
use PaginiumCMS\Core\I18n\Services\TranslationFileManager;
use PaginiumCMS\Core\I18n\Services\TranslationMessageTreeParser;
use PaginiumCMS\Core\I18n\Services\TranslationPolicyValidator;
use PaginiumCMS\Http\Controllers\I18nRuntimeController;
use PaginiumCMS\Core\Git\Services\GitCapabilityProbe;
use PaginiumCMS\Core\Git\Services\GitPathValidator;
use PaginiumCMS\Core\Git\Services\GitPublishDispatcher;
use PaginiumCMS\Core\Git\Services\GitPublishService;
use PaginiumCMS\Core\Git\Services\GitPublishSettings;
use PaginiumCMS\Core\Git\Services\LocalGitProcess;
use PaginiumCMS\Core\Git\Services\GitHubApiClient;
use PaginiumCMS\Core\Git\Services\GitHubApiPublisher;
use PaginiumCMS\Core\Git\Services\LocalGitPublisher;
use PaginiumCMS\Core\Git\Services\PublishPlanner;
use PaginiumCMS\Core\Git\Services\PublishQueueStore;
use PaginiumCMS\Core\Translation\Contracts\TranslationHttpTransport;
use PaginiumCMS\Core\Translation\Services\TranslationHttpClient;
use PaginiumCMS\Core\Translation\Services\TranslationPlaceholderGuard;
use PaginiumCMS\Core\Translation\Services\TranslationProposalStore;
use PaginiumCMS\Core\Translation\Services\TranslationCredentialResolver;
use PaginiumCMS\Core\Translation\Services\TranslationFixedHostPolicy;
use PaginiumCMS\Core\Translation\Services\TranslationProviderRegistry;
use PaginiumCMS\Core\Translation\Services\TranslationUsageMeter;
use PaginiumCMS\Core\Translation\Services\TranslationQuotaStore;
use PaginiumCMS\Core\Translation\Services\TranslationService;
use PaginiumCMS\Core\Translation\Services\TranslationSettings;
use PaginiumCMS\Http\Controllers\Admin\ContentTranslationController;
use PaginiumCMS\Core\Agent\Services\AgentSettings;
use PaginiumCMS\Core\Agent\Services\PublicChatSettings;
use PaginiumCMS\Core\Agent\Services\PublicChatBudgetStore;
use PaginiumCMS\Core\Agent\Services\PublicContextRetriever;
use PaginiumCMS\Core\Agent\Services\ContentIndexPublishedSearch;
use PaginiumCMS\Core\Agent\Services\PublicChatService;
use PaginiumCMS\Core\Agent\Services\SharedAgentPublicChatLlm;
use PaginiumCMS\Core\Agent\Services\AgentBudgetStore;
use PaginiumCMS\Core\Agent\Services\AgentProposalStore;
use PaginiumCMS\Core\Agent\Services\AgentRunStore;
use PaginiumCMS\Core\Agent\Services\AgentLlmProviderRegistry;
use PaginiumCMS\Core\Agent\Services\AgentToolRegistry;
use PaginiumCMS\Core\Agent\Services\AgentOrchestrator;
use PaginiumCMS\Core\Agent\Services\AgentApplyService;
use PaginiumCMS\Core\Agent\Contracts\AgentRunExecutorInterface;
use PaginiumCMS\Core\Agent\Services\AgentService;
use PaginiumCMS\Core\Scheduler\Handlers\AgentRunHandler;
use PaginiumCMS\Http\Controllers\Admin\AgentController;
use PaginiumCMS\Core\Hook\HookManager;
use PaginiumCMS\Core\Hook\Services\HookEmitter;
use PaginiumCMS\Core\Hook\Services\SafeHookRunner;
use PaginiumCMS\Core\FlatFile\Contracts\ContentRepositoryInterface;
use PaginiumCMS\Core\FlatFile\Contracts\FileReaderInterface;
use PaginiumCMS\Core\FlatFile\Contracts\FileWriterInterface;
use PaginiumCMS\Core\FlatFile\Contracts\FrontMatterParserInterface;
use PaginiumCMS\Core\FlatFile\Contracts\MarkdownContentParserInterface;
use PaginiumCMS\Core\FlatFile\Contracts\MarkdownParserInterface;
use PaginiumCMS\Core\Conflict\Contracts\ConflictLoggerInterface;
use PaginiumCMS\Core\Content\BlogAuthorSettings;
use PaginiumCMS\Core\Content\Services\BlogSidebarService;
use PaginiumCMS\Core\Content\Services\BlogTagFacetService;
use PaginiumCMS\Core\Content\Services\CategoryCatalogSeeder;
use PaginiumCMS\Core\Content\Services\CategoryRepository;
use PaginiumCMS\Core\Content\LocalizedContentApplicator;
use PaginiumCMS\Core\Content\LocalizedContentMigrationService;
use PaginiumCMS\Core\Content\LocalizedContentNormalizer;
use PaginiumCMS\Core\Content\LocalizedContentValidator;
use PaginiumCMS\Core\Content\LocalizedContentWriter;
use PaginiumCMS\Core\Content\LocaleResolver;
use PaginiumCMS\Core\Conflict\Services\ConflictLogger;
use PaginiumCMS\Core\Drafts\Contracts\DraftManagerInterface;
use PaginiumCMS\Core\Drafts\Services\DraftManager;
use PaginiumCMS\Core\Editor\Services\EditorComponentRegistry;
use PaginiumCMS\Core\Editor\Services\EditorContentValidator;
use PaginiumCMS\Core\Editor\Services\EditorProfileService;
use PaginiumCMS\Core\Editor\Services\ExternalEmbedContentService;
use PaginiumCMS\Core\Editor\Services\ExternalEmbedShortcode;
use PaginiumCMS\Core\Editor\Services\HtmlSafeShortcode;
use PaginiumCMS\Core\Editor\Services\TrustedHtmlContentService;
use PaginiumCMS\Core\Security\Services\TrustedHtmlPurifier;
use PaginiumCMS\Core\Editor\Services\TiptapHtmlRenderer;
use PaginiumCMS\Core\Editor\Services\ContentBodyRenderer;
use PaginiumCMS\Core\FlatFile\Services\ContentExportService;
use PaginiumCMS\Core\FlatFile\Services\ContentImportService;
use PaginiumCMS\Core\FlatFile\Services\ContentBulkTagService;
use PaginiumCMS\Core\FlatFile\Services\ContentDuplicationService;
use PaginiumCMS\Core\FlatFile\Services\ContentRepository;
use PaginiumCMS\Core\Import\ContentImportSourceRegistry;
use PaginiumCMS\Core\Import\ContentMigrationArchiveExtractor;
use PaginiumCMS\Core\Import\GhostJsonImporter;
use PaginiumCMS\Core\Import\GravPagesImporter;
use PaginiumCMS\Core\Import\HugoSiteImporter;
use PaginiumCMS\Core\Import\JekyllSiteImporter;
use PaginiumCMS\Core\Import\MarkdownSiteImportScanner;
use PaginiumCMS\Core\Import\WordPressWxrImporter;
use PaginiumCMS\Http\Controllers\Admin\ContentMigrationController;
use PaginiumCMS\Core\FlatFile\Services\ContentIndexService;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexCapabilityProbe;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexFactory;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexInterface;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexPaths;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexRebuilder;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexSqliteStore;
use PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexSync;
use PaginiumCMS\Core\HybridEngine\QueryIndex\SqliteQueryIndex;
use PaginiumCMS\Core\FlatFile\Services\ContentStalenessService;
use PaginiumCMS\Core\FlatFile\Services\JsonContentStorage;
use PaginiumCMS\Core\FlatFile\Services\MarkdownContentStorage;
use PaginiumCMS\Core\FlatFile\Services\ContentStorageRetentionService;
use PaginiumCMS\Core\FlatFile\Services\TrashService;
use PaginiumCMS\Core\Feeds\Services\FeedGenerator;
use PaginiumCMS\Core\Feeds\Services\RobotsTxtGenerator;
use PaginiumCMS\Core\Feeds\Services\SitemapGenerator;
use PaginiumCMS\Core\Seo\Services\NotFoundHitStore;
use PaginiumCMS\Core\Seo\Services\RedirectStore;
use PaginiumCMS\Core\Webhooks\Services\OutboundWebhookDispatcher;
use PaginiumCMS\Core\Gdpr\Services\GdprExportService;
use PaginiumCMS\Core\Gdpr\Services\GdprAnonymizeService;
use PaginiumCMS\Core\Webhooks\Services\WebhookDeliveryService;
use PaginiumCMS\Core\Webhooks\Services\WebhookDeliveryStore;
use PaginiumCMS\Core\Webhooks\Services\WebhookHookRegistrar;
use PaginiumCMS\Core\Webhooks\Services\WebhookRegistryStore;
use PaginiumCMS\Core\Seo\Services\SeoMetaBuilder;
use PaginiumCMS\Core\Security\ClientIpResolver;
use PaginiumCMS\Core\Security\SecurityLogger;
use PaginiumCMS\Core\Security\Services\ContentSecuritySanitizer;
use PaginiumCMS\Core\Security\Services\LoginAttemptTracker;
use PaginiumCMS\Core\Security\Services\OutboundUrlGuard;
use PaginiumCMS\Core\Security\Services\UploadSecurityValidator;
use PaginiumCMS\Core\Security\Services\ZipEntryGuard;
use PaginiumCMS\Core\Security\Upload\UploadArchiveValidator;
use PaginiumCMS\Core\Security\Upload\UploadAuditLogger;
use PaginiumCMS\Core\Security\Upload\UploadFilenameGuard;
use PaginiumCMS\Core\Security\Upload\PolyglotUploadGuard;
use PaginiumCMS\Core\Security\Upload\UploadMagicByteInspector;
use PaginiumCMS\Core\Security\Upload\UploadPolicyEngine;
use PaginiumCMS\Core\Security\Upload\UploadPolicyProfile;
use PaginiumCMS\Core\Security\Upload\UploadQuotaGuard;
use PaginiumCMS\Core\Security\Firewall\FirewallBanStore;
use PaginiumCMS\Core\Security\Firewall\FirewallIncidentLogger;
use PaginiumCMS\Core\Security\Firewall\FirewallScenarioRegistry;
use PaginiumCMS\Core\Security\Firewall\FirewallScanner;
use PaginiumCMS\Core\Security\Firewall\FirewallService;
use PaginiumCMS\Core\Logging\LogStoragePaths;
use PaginiumCMS\Core\Logging\Services\ApplicationLogMessageFormatter;
use PaginiumCMS\Core\Logging\Services\ApplicationLogExportService;
use PaginiumCMS\Core\Logging\Services\ApplicationLogReader;
use PaginiumCMS\Core\Logging\Services\AccessLogService;
use PaginiumCMS\Core\Logging\Services\LogRetentionService;
use PaginiumCMS\Core\Logging\Contracts\LogWriterInterface;
use PaginiumCMS\Core\FlatFile\Services\ContentMetaGenerator;
use PaginiumCMS\Core\FlatFile\Services\ContentRevision;
use PaginiumCMS\Core\FlatFile\Services\ContentScheduledPublishService;
use PaginiumCMS\Core\FlatFile\Services\FrontMatterParser;
use PaginiumCMS\Core\FlatFile\Services\MarkdownContentParser;
use PaginiumCMS\Core\FlatFile\Services\MarkdownParser;
use PaginiumCMS\Core\Locking\Contracts\LockManagerInterface;
use PaginiumCMS\Core\Locking\Services\LockManager;
use PaginiumCMS\Core\Logging\Contracts\LoggerInterface;
use PaginiumCMS\Core\Performance\PerformanceContext;
use PaginiumCMS\Core\Performance\Services\InstrumentedStorage;
use PaginiumCMS\Core\Storage\StorageFactory;
use PaginiumCMS\Core\Storage\Contracts\StorageInterface;
use PaginiumCMS\Core\Storage\Services\EngineCapabilityProbe;
use PaginiumCMS\Core\Validation\DocumentSchemaRegistry;
use PaginiumCMS\Core\Validation\DocumentValidator;
use PaginiumCMS\Core\Settings\Contracts\SettingsRepositoryInterface;
use PaginiumCMS\Core\Settings\Services\SettingsRepository;
use PaginiumCMS\Core\Search\Services\AdvancedSearchService;
use PaginiumCMS\Core\Validation\Validator;
use PaginiumCMS\Core\Versioning\Services\ContentVersioningService;
use PaginiumCMS\Core\Workflow\Services\OtpWorkflowService;
use PaginiumCMS\Core\Versioning\Services\EnhancedVersionManager;
use PaginiumCMS\Http\Controllers\Admin\CacheController;
use PaginiumCMS\Http\Controllers\Admin\AnalyticsController;
use PaginiumCMS\Http\Controllers\Analytics\AnalyticsPageviewController;
use PaginiumCMS\Http\Controllers\Admin\AuditTrailController;
use PaginiumCMS\Http\Controllers\Admin\DashboardController;
use PaginiumCMS\Http\Controllers\Admin\HealthController;
use PaginiumCMS\Core\GitHub\Services\GitHubService;
use PaginiumCMS\Core\Scheduler\Handlers\GitPublishHandler;
use PaginiumCMS\Core\Scheduler\Handlers\StaticRebuildHandler;
use PaginiumCMS\Core\StaticSite\StaticHtmlServer;
use PaginiumCMS\Core\StaticSite\StaticSiteCompiler;
use PaginiumCMS\Core\StaticSite\StaticSiteDispatcher;
use PaginiumCMS\Core\StaticSite\StaticSiteGenerator;
use PaginiumCMS\Core\StaticSite\StaticSiteSettings;
use PaginiumCMS\Http\Controllers\Admin\GitHubController;
use PaginiumCMS\Http\Controllers\Admin\GitPublishController;
use PaginiumCMS\Http\Controllers\Admin\StaticSiteController;
use PaginiumCMS\Http\Controllers\PublicApi\StaticHtmlController;
use PaginiumCMS\Http\Controllers\Admin\MessageController;
use PaginiumCMS\Modules\Messages\Services\DeskInboxService;
use PaginiumCMS\Modules\Messages\Services\MessageDeskService;
use PaginiumCMS\Modules\Messages\Services\MessageRoutingStore;
use PaginiumCMS\Modules\Messages\Services\ReplyMailboxResolver;
use PaginiumCMS\Modules\Messages\Services\VisitorReplyMailer;
use PaginiumCMS\Core\Validation\VisitorEmailGuard;
use PaginiumCMS\Core\Validation\VisitorPhoneGuard;
use PaginiumCMS\Http\Controllers\Admin\NotificationController;
use PaginiumCMS\Http\Controllers\Admin\CodeEditorController;
use PaginiumCMS\Http\Controllers\Admin\DemoController;
use PaginiumCMS\Http\Controllers\Admin\DeveloperController;
use PaginiumCMS\Http\Controllers\Admin\GatedCodeEditorController;
use PaginiumCMS\Http\Controllers\Admin\ExtensionsController;
use PaginiumCMS\Http\Controllers\Admin\ShortcodeController;
use PaginiumCMS\Http\Controllers\Admin\WidgetController;
use PaginiumCMS\Http\Controllers\Admin\TeamController;
use PaginiumCMS\Http\Controllers\Admin\TeamChatController;
use PaginiumCMS\Http\Controllers\Admin\RegistrationOptionsController;
use PaginiumCMS\Http\Controllers\Admin\RegistrationInvitesController;
use PaginiumCMS\Http\Middleware\TeamChatRateLimitMiddleware;
use PaginiumCMS\Http\Middleware\InviteRegisterRateLimitMiddleware;
use PaginiumCMS\Modules\Teams\Services\TeamChatStore;
use PaginiumCMS\Modules\Security\Services\RegistrationOptionsStore;
use PaginiumCMS\Modules\Security\Services\RegistrationService;
use PaginiumCMS\Modules\Security\Services\RegistrationInviteStore;
use PaginiumCMS\Modules\Security\Services\RegistrationInviteService;
use PaginiumCMS\Core\Teams\Services\TeamRepository;
use PaginiumCMS\Http\Controllers\Admin\EventController;
use PaginiumCMS\Core\Events\Services\EventRepository;
use PaginiumCMS\Http\Controllers\Admin\TimeEntryController;
use PaginiumCMS\Core\TimeTracking\Services\TimeEntryRepository;
use PaginiumCMS\Core\ComingSoon\Services\ComingSoonRepository;
use PaginiumCMS\Http\Controllers\Admin\ComingSoonController;
use PaginiumCMS\Core\Support\Services\SupportKanbanRepository;
use PaginiumCMS\Core\Support\Services\TeamKanbanAccess;
use PaginiumCMS\Http\Controllers\Admin\SupportKanbanController;
use PaginiumCMS\Http\Controllers\Admin\TeamKanbanController;
use PaginiumCMS\Core\Mail\Services\MailboxSecretRepository;
use PaginiumCMS\Core\Mail\Services\MailClientStateRepository;
use PaginiumCMS\Core\Mail\Services\DomainMailService;
use PaginiumCMS\Http\Controllers\Admin\MailController;
use PaginiumCMS\Http\Controllers\Auth\AccountController;
use PaginiumCMS\Modules\Security\Services\SocialAccountLinkProbe;
use PaginiumCMS\Modules\Security\Services\StaffPresenceStore;
use PaginiumCMS\Modules\Security\Services\PublishedStaffDirectory;
use PaginiumCMS\Http\Controllers\PublicApi\StaffDirectoryController;
use PaginiumCMS\Http\Middleware\StaffChatRateLimitMiddleware;
use PaginiumCMS\Http\Controllers\Admin\SnippetController;
use PaginiumCMS\Http\Controllers\Admin\ThemesController;
use PaginiumCMS\Http\Controllers\Admin\ThemeStudioController;
use PaginiumCMS\Http\Controllers\Admin\BlueprintController;
use PaginiumCMS\Core\Setup\Services\FirstAdminBootstrapService;
use PaginiumCMS\Core\Setup\Services\SetupAccessGuard;
use PaginiumCMS\Core\Setup\Services\SetupPreflightService;
use PaginiumCMS\Core\Setup\Services\SetupStatusService;
use PaginiumCMS\Http\Controllers\Setup\SetupController;
use PaginiumCMS\Http\Controllers\Origin\OriginController;
use PaginiumCMS\Http\Controllers\Admin\AclController;
use PaginiumCMS\Http\Controllers\Admin\SecurityAuditController;
use PaginiumCMS\Http\Controllers\Admin\ApiKeyController;
use PaginiumCMS\Http\Controllers\Admin\NotFoundReportController;
use PaginiumCMS\Http\Controllers\Admin\WebhookController;
use PaginiumCMS\Http\Controllers\Admin\GdprController;
use PaginiumCMS\Http\Controllers\Admin\FormController;
use PaginiumCMS\Http\Controllers\Admin\RedirectController;
use PaginiumCMS\Http\Controllers\Public\PublicFormController;
use PaginiumCMS\Http\Controllers\Public\PublicChatController;
use PaginiumCMS\Http\Controllers\Headless\HeadlessTokenController;
use PaginiumCMS\Http\Controllers\Admin\SettingsController;
use PaginiumCMS\Http\Controllers\Admin\TranslationController;
use PaginiumCMS\Http\Controllers\Auth\SsoController;
use PaginiumCMS\Http\Controllers\Admin\TrashController;
use PaginiumCMS\Http\Controllers\Admin\FirewallController;
use PaginiumCMS\Http\Controllers\Admin\LogController;
use PaginiumCMS\Http\Controllers\Gallery\GalleryAdminController;
use PaginiumCMS\Http\Controllers\Gallery\GalleryPublicController;
use PaginiumCMS\Http\Controllers\ProjectPlanner\ProjectPlanController;
use PaginiumCMS\Http\Controllers\Feeds\FeedController;
use PaginiumCMS\Http\Controllers\Seo\SeoController;
use PaginiumCMS\Http\Controllers\Admin\VersionController;
use PaginiumCMS\Http\Controllers\Admin\WorkflowController;
use PaginiumCMS\Http\Controllers\Admin\ConflictController;
use PaginiumCMS\Http\Controllers\Admin\CountsController;
use PaginiumCMS\Http\Controllers\Admin\UserController;
use PaginiumCMS\Http\Controllers\Validation\ValidationController;
use PaginiumCMS\Http\Controllers\Comments\CommentsController;
use PaginiumCMS\Http\Controllers\Contact\ContactController;
use PaginiumCMS\Http\Controllers\Navigation\NavigationController;
use PaginiumCMS\Http\Controllers\Content\BlogSidebarController;
use PaginiumCMS\Http\Controllers\Content\CategoriesController;
use PaginiumCMS\Http\Controllers\Content\ContentController;
use PaginiumCMS\Http\Controllers\Content\ContentMetaController;
use PaginiumCMS\Http\Controllers\Content\EditorialCalendarController;
use PaginiumCMS\Http\Controllers\Content\DraftController;
use PaginiumCMS\Http\Controllers\Content\SearchController;
use PaginiumCMS\Http\Extensions\Capabilities\PluginCapabilityAuditor;
use PaginiumCMS\Http\Extensions\Capabilities\PluginCapabilityBroker;
use PaginiumCMS\Http\Extensions\Capabilities\PluginCapabilityUsageScanner;
use PaginiumCMS\Http\Extensions\Commands\PluginCreateCommand;
use PaginiumCMS\Http\Extensions\Commands\PluginScanCommand;
use PaginiumCMS\Http\Extensions\Contracts\PluginManagerInterface;
use PaginiumCMS\Http\Extensions\Services\ExtensionManifestValidator;
use PaginiumCMS\Http\Extensions\Services\PluginHealthStore;
use PaginiumCMS\Http\Extensions\Services\PluginImporter;
use PaginiumCMS\Http\Extensions\Services\PluginManager;
use PaginiumCMS\Http\Extensions\Services\PluginPolicyScanner;
use PaginiumCMS\Http\Extensions\Services\PluginRegistry;
use PaginiumCMS\Http\Extensions\Services\PluginScanService;
use PaginiumCMS\Http\Extensions\Services\PluginScaffoldService;
use PaginiumCMS\Http\Themes\Services\ThemeCatalogSeeder;
use PaginiumCMS\Http\Themes\Services\ThemeImporter;
use PaginiumCMS\Http\Themes\Services\ThemeManager;
use PaginiumCMS\Http\Themes\Services\ThemeStudioNormalizeService;
use PaginiumCMS\Http\Themes\Services\ThemeStudioPersistService;
use PaginiumCMS\Http\Themes\Services\ThemeStudioPreviewService;
use PaginiumCMS\Http\Themes\Services\ThemeStudioService;
use PaginiumCMS\Http\Themes\Services\ThemeStudioValidator;
use PaginiumCMS\Http\Themes\Services\ThemeManifestValidator;
use PaginiumCMS\Http\Themes\Services\ThemeStarterPackageService;
use PaginiumCMS\Http\Themes\Services\ThemeRegistry;
use PaginiumCMS\Http\Themes\Services\ThemeRuntimeService;
use PaginiumCMS\Http\Themes\Services\ThemeScriptIntegrityService;
use PaginiumCMS\Http\Themes\Services\ThemeCspScriptSrcContributor;
use PaginiumCMS\Http\Controllers\Themes\ThemeAssetController;
use PaginiumCMS\Http\Controllers\Admin\PlaygroundController;
use PaginiumCMS\Http\Security\CspDirectiveContributorInterface;
use PaginiumCMS\Http\Security\CspScriptSrcContributorInterface;
use PaginiumCMS\Modules\Playground\PlaygroundPackRegistry;
use PaginiumCMS\Modules\Playground\PlaygroundSettings;
use PaginiumCMS\Modules\Playground\PlaygroundArchiveDownloader;
use PaginiumCMS\Modules\Playground\PlaygroundPackGitImporter;
use PaginiumCMS\Modules\Playground\Contracts\PlaygroundArchiveDownloaderInterface;
use PaginiumCMS\Http\Support\JsonResponder;
use PaginiumCMS\Http\Controllers\Locking\LockController;
use PaginiumCMS\Http\Controllers\Media\MediaController;
use PaginiumCMS\Http\Middleware\AnalyticsPageviewRateLimitMiddleware;
use PaginiumCMS\Http\Middleware\DeveloperModeMiddleware;
use PaginiumCMS\Modules\Comments\Contracts\CommentsRepositoryInterface;
use PaginiumCMS\Modules\Comments\Services\CommentPolicyResolver;
use PaginiumCMS\Modules\Comments\Services\CommentSpamHeuristicService;
use PaginiumCMS\Modules\Comments\Services\CommentSubmissionVelocityStore;
use PaginiumCMS\Modules\Comments\Services\DisposableEmailDomainList;
use PaginiumCMS\Modules\Comments\Services\CommentsRepository;
use PaginiumCMS\Modules\Messages\Contracts\MessageRepositoryInterface;
use PaginiumCMS\Modules\Messages\Services\MessageRepository;
use PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface;
use PaginiumCMS\Modules\Navigation\Contracts\NavigationRepositoryInterface;
use PaginiumCMS\Modules\Navigation\Services\NavigationRepository;
use PaginiumCMS\Modules\Navigation\Services\NavigationRichFieldValidator;
use PaginiumCMS\Modules\Navigation\Services\SecondaryNavigationRepository;
use PaginiumCMS\Modules\Gallery\Contracts\GalleryRepositoryInterface;
use PaginiumCMS\Modules\Gallery\Services\GalleryRepository;
use PaginiumCMS\Modules\Gallery\Services\GalleryItemValidator;
use PaginiumCMS\Modules\ProjectPlanner\Contracts\ProjectPlanRepositoryInterface;
use PaginiumCMS\Modules\ProjectPlanner\Repositories\ProjectPlanRepository;
use PaginiumCMS\Modules\ProjectPlanner\Services\ProjectPlanDocumentValidator;
use PaginiumCMS\Modules\ProjectPlanner\Services\ProjectPlanProgressService;
use PaginiumCMS\Modules\ProjectPlanner\Services\ProjectPlanApiPresenter;
use PaginiumCMS\Modules\ProjectPlanner\Services\ProjectPlanContentSyncService;
use PaginiumCMS\Modules\ProjectPlanner\Services\ProjectPlanHookRegistrar;
use PaginiumCMS\Modules\Media\Contracts\MediaRepositoryInterface;
use PaginiumCMS\Modules\Media\Services\MediaImageOptimizer;
use PaginiumCMS\Modules\Media\Services\MediaOptimizePreviewStore;
use PaginiumCMS\Modules\Media\Services\MediaRepository;
use PaginiumCMS\Modules\Media\Commands\MediaMigrateCommand;
use PaginiumCMS\Modules\Media\Commands\MediaReconcileCommand;
use PaginiumCMS\Modules\Media\Services\MediaRegistryReconcileService;
use PaginiumCMS\Modules\Media\Commands\MediaMigrateRollbackCommand;
use PaginiumCMS\Modules\Media\Commands\MediaMigrateVerifyCommand;
use PaginiumCMS\Modules\Media\Commands\MediaStorageProbeCommand;
use PaginiumCMS\Modules\Media\Services\MediaMigrationJournalStore;
use PaginiumCMS\Modules\Media\Services\MediaMigrationService;
use PaginiumCMS\Modules\Media\Services\MediaStorageCapabilityProbe;
use PaginiumCMS\Modules\Media\Services\MediaStorageFactory;
use PaginiumCMS\Modules\Media\Services\MediaUrlResolver;
use PaginiumCMS\Modules\Media\Contracts\S3MediaFilesystemFactoryInterface;
use PaginiumCMS\Modules\Media\Services\S3MediaFilesystemFactory;
use PaginiumCMS\Modules\Media\Services\StockImageCatalog;
use PaginiumCMS\Modules\Media\Services\StockImageImporter;
use PaginiumCMS\Modules\Demo\Contracts\DemoDataProviderInterface;
use PaginiumCMS\Modules\Demo\Commands\RunDemoResetCommand;
use PaginiumCMS\Modules\Demo\Services\DemoDataProvider;
use PaginiumCMS\Modules\Demo\Services\DemoLoginGuard;
use PaginiumCMS\Modules\Demo\Services\DemoMode;
use PaginiumCMS\Modules\Origin\Services\FeatureProbeRegistry;
use PaginiumCMS\Modules\Origin\Services\CatalogDeployStatusResolver;
use PaginiumCMS\Modules\Origin\Services\ImplementationChecklistReader;
use PaginiumCMS\Modules\Origin\Services\OriginCatalogLabelResolver;
use PaginiumCMS\Modules\Origin\Services\ProjectCatalogMergeService;
use PaginiumCMS\Modules\Origin\Services\ProjectCatalogReader;
use PaginiumCMS\Modules\Origin\Services\OriginPanelMode;
use PaginiumCMS\Modules\Origin\Services\ProbeSupport;
use PaginiumCMS\Modules\Demo\Services\DemoStorageQuotaService;
use PaginiumCMS\Modules\Demo\Services\DemoResetScheduler;
use PaginiumCMS\Modules\Demo\Services\DemoStorageService;
use PaginiumCMS\Modules\Security\Services\AclRepository;
use PaginiumCMS\Modules\Security\Services\AccessControlSyncService;
use PaginiumCMS\Modules\Security\Services\AuthorizationManager;
use PaginiumCMS\Modules\Security\Services\OAuthSsoService;
use PaginiumCMS\Modules\Security\Services\ContentPathAclGuard;
use PaginiumCMS\Modules\Security\Services\PathAclService;
use PaginiumCMS\Modules\Security\Services\SecurityAuditStore;
use PaginiumCMS\Modules\Security\Services\SessionManager;
use PaginiumCMS\Modules\Security\Contracts\AuthenticationInterface;
use PaginiumCMS\Modules\Security\Contracts\AuthorizationInterface;
use PaginiumCMS\Modules\Security\Contracts\PasswordPolicyInterface;
use PaginiumCMS\Modules\Security\Contracts\TwoFactorInterface;
use PaginiumCMS\Core\Content\AvatarImageProcessor;
use PaginiumCMS\Modules\Security\Services\UserAvatarService;
use PaginiumCMS\Modules\Security\Services\UserRepository;
use PaginiumCMS\Modules\Security\Services\RoleCatalogSeeder;
use PaginiumCMS\Modules\Security\Services\RoleRepository;
use PaginiumCMS\Http\Controllers\Admin\RolesController;

use function DI\create;
use function DI\get;

return [
    // FlatFile content stack
    FrontMatterParserInterface::class => create(FrontMatterParser::class),
    MarkdownContentParserInterface::class => create(MarkdownContentParser::class),
    ContentMetaGenerator::class => create(ContentMetaGenerator::class)
        ->constructor(get(MarkdownContentParserInterface::class)),
    TiptapHtmlRenderer::class => create(TiptapHtmlRenderer::class),
    ContentSecuritySanitizer::class => create(ContentSecuritySanitizer::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    ZipEntryGuard::class => create(ZipEntryGuard::class),
    UploadMagicByteInspector::class => create(UploadMagicByteInspector::class),
    UploadFilenameGuard::class => create(UploadFilenameGuard::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    UploadPolicyProfile::class => create(UploadPolicyProfile::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    UploadArchiveValidator::class => create(UploadArchiveValidator::class)
        ->constructor(get(ZipEntryGuard::class)),
    UploadQuotaGuard::class => create(UploadQuotaGuard::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    UploadAuditLogger::class => create(UploadAuditLogger::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(SecurityAuditStore::class)
        ),
    PolyglotUploadGuard::class => create(PolyglotUploadGuard::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    UploadPolicyEngine::class => create(UploadPolicyEngine::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(UploadPolicyProfile::class),
            get(UploadFilenameGuard::class),
            get(UploadMagicByteInspector::class),
            get(UploadArchiveValidator::class),
            get(UploadQuotaGuard::class),
            get(UploadAuditLogger::class),
            get(PolyglotUploadGuard::class)
        ),
    UploadSecurityValidator::class => create(UploadSecurityValidator::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(UploadPolicyEngine::class)
        ),
    OutboundUrlGuard::class => static fn (): OutboundUrlGuard => OutboundUrlGuard::fromEnv(),
    ContentBodyRenderer::class => create(ContentBodyRenderer::class)
        ->constructor(
            get(MarkdownContentParserInterface::class),
            get(TiptapHtmlRenderer::class),
            get(ContentSecuritySanitizer::class),
            get(ShortcodeExpanderService::class)
        ),
    MarkdownParserInterface::class => create(MarkdownParser::class)
        ->constructor(
            get(FrontMatterParserInterface::class),
            get(ContentBodyRenderer::class)
        ),
    MarkdownContentStorage::class => create(MarkdownContentStorage::class)
        ->constructor(get(MarkdownParserInterface::class)),
    JsonContentStorage::class => create(JsonContentStorage::class)
        ->constructor(get(ContentBodyRenderer::class)),
    ContentIndexService::class => create(ContentIndexService::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(LocalizedContentNormalizer::class),
            get(ContentStalenessService::class),
            'data/index/content.json'
        ),
    ContentStalenessService::class => create(ContentStalenessService::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    JsonResponder::class => create(JsonResponder::class),
    ContentRepositoryInterface::class => create(ContentRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(ContentIndexService::class),
            get(QueryIndexInterface::class),
            get(MarkdownContentStorage::class),
            get(JsonContentStorage::class),
            get(SettingsRepositoryInterface::class),
            get(StorageInterface::class),
            get(GitPublishDispatcher::class),
            get(LocalizedContentWriter::class),
            get(StaticSiteDispatcher::class)
        ),
    ContentDuplicationService::class => create(ContentDuplicationService::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(DynamicValidator::class)
        ),
    ContentBulkTagService::class => create(ContentBulkTagService::class),

    // === Blok: Hybrid Engine storage (Iteration 68) ===
    DocumentSchemaRegistry::class => function () {
        return DocumentSchemaRegistry::createWithDefaults();
    },
    DocumentValidator::class => create(DocumentValidator::class)
        ->constructor(get(DocumentSchemaRegistry::class)),
    StorageFactory::class => create(StorageFactory::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(\PaginiumCMS\Core\FlatFile\Services\FileValidator::class)
        ),
    StorageInterface::class => function ($container) {
        /** @var StorageFactory $factory */
        $factory = $container->get(StorageFactory::class);
        $inner = $factory->create(null, true);

        return new InstrumentedStorage(
            $inner,
            $container->get(PerformanceContext::class)
        );
    },
    EngineCapabilityProbe::class => create(EngineCapabilityProbe::class),
    CacheDriverFactory::class => function () {
        return new CacheDriverFactory(dirname(__DIR__, 3) . '/storage/cache');
    },
    CacheManager::class => function ($container) {
        /** @var CacheDriverFactory $factory */
        $factory = $container->get(CacheDriverFactory::class);
        $settings = $container->get(SettingsRepositoryInterface::class);
        $engine = $settings->group('engine');
        $driver = $factory->create(
            CacheDriverFactory::driverFromEngineSettings($engine),
            true,
            $engine
        );

        return new CacheManager(
            $driver,
            'paginium_',
            dirname(__DIR__, 3) . '/storage/cache/locks'
        );
    },
    CacheCapabilityProbe::class => create(CacheCapabilityProbe::class),
    QueryIndexPaths::class => create(QueryIndexPaths::class)
        ->constructor(get(FileReaderInterface::class)),
    QueryIndexSqliteStore::class => create(QueryIndexSqliteStore::class)
        ->constructor(get(QueryIndexPaths::class)),
    QueryIndexRebuilder::class => create(QueryIndexRebuilder::class)
        ->constructor(
            get(ContentIndexService::class),
            get(QueryIndexSqliteStore::class)
        ),
    QueryIndexCapabilityProbe::class => create(QueryIndexCapabilityProbe::class)
        ->constructor(
            get(QueryIndexPaths::class),
            get(QueryIndexSqliteStore::class),
            get(ContentIndexService::class)
        ),
    QueryIndexSync::class => create(QueryIndexSync::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(QueryIndexCapabilityProbe::class),
            get(QueryIndexSqliteStore::class),
            get(\PaginiumCMS\Core\Notification\Services\IncidentNotifier::class)
        ),
    QueryIndexRuntimeWatch::class => create(QueryIndexRuntimeWatch::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(QueryIndexCapabilityProbe::class),
            get(QueryIndexPaths::class),
            get(QueryIndexSqliteStore::class)
        ),
    QueryIndexFailureHandler::class => create(QueryIndexFailureHandler::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(QueryIndexRuntimeWatch::class),
            get(\PaginiumCMS\Core\Notification\Services\IncidentNotifier::class),
            get(CacheManager::class),
            get(SecurityLogger::class)
        ),
    QueryIndexWatchMiddleware::class => create(QueryIndexWatchMiddleware::class)
        ->constructor(
            get(QueryIndexRuntimeWatch::class),
            get(QueryIndexFailureHandler::class)
        ),
    QueryIndexAdminService::class => create(QueryIndexAdminService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(QueryIndexCapabilityProbe::class),
            get(QueryIndexRebuilder::class),
            get(ContentIndexService::class)
        ),
    QueryIndexController::class => create(QueryIndexController::class)
        ->constructor(
            get(QueryIndexAdminService::class),
            get(SecurityLogger::class),
            get(JsonResponder::class)
        ),
    QueryIndexStatusCommand::class => create(QueryIndexStatusCommand::class)
        ->constructor(get(QueryIndexAdminService::class)),
    QueryIndexRebuildCommand::class => create(QueryIndexRebuildCommand::class)
        ->constructor(get(QueryIndexAdminService::class)),
    SqliteQueryIndex::class => create(SqliteQueryIndex::class)
        ->constructor(
            get(QueryIndexPaths::class),
            get(ContentStalenessService::class),
            get(QueryIndexRebuilder::class)
        ),
    QueryIndexFactory::class => create(QueryIndexFactory::class)
        ->constructor(
            get(ContentIndexService::class),
            get(SettingsRepositoryInterface::class),
            get(QueryIndexCapabilityProbe::class),
            get(SqliteQueryIndex::class),
            get(QueryIndexFailureHandler::class)
        ),
    QueryIndexInterface::class => function ($container) {
        /** @var QueryIndexFactory $factory */
        $factory = $container->get(QueryIndexFactory::class);

        return $factory->create();
    },

    // === Blok: Nastavenia + validácia (Iterácia 4) ===
    // Zdieľaný validator (bezstavový) – používa ho SettingsRepository aj ďalšie moduly.
    Validator::class => create(Validator::class),

    // Flat-file úložisko nastavení – produkcia: data/settings.json; PHPUnit/HTTP testy: data/settings.testing.json
    SettingsRepositoryInterface::class => function ($container) {
        $appEnv = (string) (getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'development'));
        $settingsFile = in_array($appEnv, ['testing', 'test'], true)
            ? 'data/settings.testing.json'
            : 'data/settings.json';

        return new SettingsRepository(
            $container->get(FileWriterInterface::class),
            $container->get(StorageInterface::class),
            $container->get(Validator::class),
            $settingsFile,
            $container->get(\PaginiumCMS\Core\Security\Services\EncryptionService::class),
            $container->get(DocumentValidator::class)
        );
    },
    AccessControlSyncService::class => create(AccessControlSyncService::class)
        ->constructor(get(AclRepository::class)),

    RoleRepository::class => create(RoleRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
        ),

    RoleCatalogSeeder::class => create(RoleCatalogSeeder::class)
        ->constructor(get(RoleRepository::class)),

    RolesController::class => create(RolesController::class)
        ->constructor(
            get(RoleRepository::class),
            get(RoleCatalogSeeder::class),
            get(UserRepository::class),
            get(AuthorizationManager::class),
            get(JsonResponder::class),
        ),

    SettingsController::class => create(SettingsController::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(JsonResponder::class),
            get(SecurityLogger::class),
            get(DemoMode::class),
            get(EditorProfileService::class),
            get(EditorComponentRegistry::class),
            get(AccessControlSyncService::class),
            get(RoleCatalogSeeder::class),
            get(AuthorizationInterface::class),
            get(SupportedLocalesRegistry::class),
            get(EngineCapabilityProbe::class),
            get(CacheCapabilityProbe::class),
            get(CacheDriverFactory::class),
            get(StorageInterface::class),
            get(GitCapabilityProbe::class),
            get(MediaStorageFactory::class),
            get(MediaStorageCapabilityProbe::class),
            get(ThemeRuntimeService::class),
            get(QueryIndexCapabilityProbe::class),
            get(ThemeScriptIntegrityService::class),
        ),

    GitPathValidator::class => create(GitPathValidator::class),
    LocalGitProcess::class => create(LocalGitProcess::class),
    GitPublishSettings::class => create(GitPublishSettings::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    PublishQueueStore::class => create(PublishQueueStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    PublishPlanner::class => create(PublishPlanner::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    LocalGitPublisher::class => create(LocalGitPublisher::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(LocalGitProcess::class),
            get(GitPathValidator::class)
        ),
    GitHubApiClient::class => create(GitHubApiClient::class),
    GitHubApiPublisher::class => create(GitHubApiPublisher::class)
        ->constructor(
            get(GitPublishSettings::class),
            get(GitPathValidator::class),
            get(FileReaderInterface::class),
            get(GitHubApiClient::class)
        ),
    GitPublishService::class => create(GitPublishService::class)
        ->constructor(
            get(GitPublishSettings::class),
            get(PublishQueueStore::class),
            get(PublishPlanner::class),
            get(LocalGitPublisher::class),
            get(GitHubApiPublisher::class),
            get(GitPathValidator::class),
            get(LoggerInterface::class)
        ),
    GitPublishDispatcher::class => create(GitPublishDispatcher::class)
        ->constructor(get(GitPublishService::class)),
    GitCapabilityProbe::class => create(GitCapabilityProbe::class)
        ->constructor(
            get(GitPublishSettings::class),
            get(LocalGitProcess::class),
            get(GitPathValidator::class),
            get(SettingsRepositoryInterface::class)
        ),
    GitPublishController::class => create(GitPublishController::class)
        ->constructor(get(GitPublishService::class), get(JsonResponder::class)),
    GitPublishHandler::class => create(GitPublishHandler::class)
        ->constructor(get(GitPublishService::class)),
    StaticSiteSettings::class => create(StaticSiteSettings::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    StaticSiteCompiler::class => create(StaticSiteCompiler::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(StaticSiteSettings::class),
            get(ContentBodyRenderer::class)
        ),
    StaticSiteDispatcher::class => create(StaticSiteDispatcher::class)
        ->constructor(
            get(StaticSiteSettings::class),
            get(StaticSiteCompiler::class)
        ),
    StaticSiteGenerator::class => create(StaticSiteGenerator::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(StaticSiteSettings::class),
            get(StaticSiteCompiler::class)
        ),
    StaticSiteController::class => create(StaticSiteController::class)
        ->constructor(get(StaticSiteGenerator::class), get(JsonResponder::class)),
    StaticHtmlServer::class => create(StaticHtmlServer::class)
        ->constructor(get(FileReaderInterface::class), get(StaticSiteSettings::class)),
    StaticHtmlController::class => create(StaticHtmlController::class)
        ->constructor(get(StaticHtmlServer::class)),
    StaticRebuildHandler::class => create(StaticRebuildHandler::class)
        ->constructor(get(StaticSiteGenerator::class)),

    TranslationHttpTransport::class => create(TranslationHttpClient::class),
    TranslationSettings::class => create(TranslationSettings::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    TranslationPlaceholderGuard::class => create(TranslationPlaceholderGuard::class),
    TranslationQuotaStore::class => create(TranslationQuotaStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(TranslationSettings::class)
        ),
    TranslationProposalStore::class => create(TranslationProposalStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    TranslationCredentialResolver::class => create(TranslationCredentialResolver::class)
        ->constructor(get(TranslationSettings::class)),
    TranslationFixedHostPolicy::class => create(TranslationFixedHostPolicy::class),
    TranslationUsageMeter::class => create(TranslationUsageMeter::class)
        ->constructor(get(TranslationQuotaStore::class)),
    TranslationProviderRegistry::class => create(TranslationProviderRegistry::class)
        ->constructor(
            get(TranslationSettings::class),
            get(TranslationHttpTransport::class),
            get(TranslationCredentialResolver::class),
            get(TranslationFixedHostPolicy::class)
        ),
    TranslationService::class => create(TranslationService::class)
        ->constructor(
            get(TranslationSettings::class),
            get(TranslationProviderRegistry::class),
            get(TranslationPlaceholderGuard::class),
            get(TranslationProposalStore::class),
            get(TranslationQuotaStore::class),
            get(ContentRepositoryInterface::class),
            get(LocalizedContentNormalizer::class),
            get(LocalizedContentWriter::class),
            get(ContentRevision::class),
            get(SecurityAuditStore::class)
        ),
    ContentTranslationController::class => create(ContentTranslationController::class)
        ->constructor(get(TranslationService::class), get(JsonResponder::class)),

    AgentSettings::class => create(AgentSettings::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    PublicChatSettings::class => create(PublicChatSettings::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    PublicChatBudgetStore::class => create(PublicChatBudgetStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    ContentIndexPublishedSearch::class => create(ContentIndexPublishedSearch::class)
        ->constructor(get(ContentIndexService::class)),
    PublicContextRetriever::class => create(PublicContextRetriever::class)
        ->constructor(
            get(ContentIndexPublishedSearch::class),
            get(ContentRepositoryInterface::class)
        ),
    SharedAgentPublicChatLlm::class => create(SharedAgentPublicChatLlm::class)
        ->constructor(
            get(AgentSettings::class),
            get(AgentLlmProviderRegistry::class)
        ),
    PublicChatService::class => create(PublicChatService::class)
        ->constructor(
            get(PublicChatSettings::class),
            get(PublicContextRetriever::class),
            get(PublicChatBudgetStore::class),
            get(SharedAgentPublicChatLlm::class),
            get(MessageRepositoryInterface::class)
        ),
    AgentBudgetStore::class => create(AgentBudgetStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(AgentSettings::class)
        ),
    AgentProposalStore::class => create(AgentProposalStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(AgentSettings::class)
        ),
    AgentRunStore::class => create(AgentRunStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    AgentLlmProviderRegistry::class => create(AgentLlmProviderRegistry::class)
        ->constructor(get(AgentSettings::class)),
    AgentToolRegistry::class => create(AgentToolRegistry::class)
        ->constructor(
            get(AgentSettings::class),
            get(ContentRepositoryInterface::class),
            get(\PaginiumCMS\Core\FlatFile\Services\ContentRevision::class),
            get(LocalizedContentNormalizer::class),
            get(\PaginiumCMS\Modules\Comments\Contracts\CommentsRepositoryInterface::class),
            get(\PaginiumCMS\Modules\Media\Contracts\MediaRepositoryInterface::class),
            get(TranslationService::class),
            get(AuthorizationInterface::class),
            get(SecurityAuditStore::class),
            get(\PaginiumCMS\Core\Content\Services\CategoryRepository::class)
        ),
    AgentOrchestrator::class => create(AgentOrchestrator::class)
        ->constructor(
            get(AgentSettings::class),
            get(AgentLlmProviderRegistry::class),
            get(AgentToolRegistry::class),
            get(AgentProposalStore::class),
            get(AgentBudgetStore::class),
            get(SecurityAuditStore::class)
        ),
    AgentApplyService::class => create(AgentApplyService::class)
        ->constructor(
            get(AgentProposalStore::class),
            get(ContentRepositoryInterface::class),
            get(\PaginiumCMS\Core\FlatFile\Services\ContentRevision::class),
            get(LocalizedContentNormalizer::class),
            get(LocalizedContentWriter::class),
            get(\PaginiumCMS\Modules\Media\Contracts\MediaRepositoryInterface::class),
            get(AuthorizationInterface::class),
            get(SecurityAuditStore::class)
        ),
    AgentService::class => create(AgentService::class)
        ->constructor(
            get(AgentSettings::class),
            get(AgentRunStore::class),
            get(AgentProposalStore::class),
            get(AgentBudgetStore::class),
            get(AgentOrchestrator::class),
            get(AgentApplyService::class),
            get(AgentLlmProviderRegistry::class),
            get(UserRepository::class)
        ),
    AgentRunExecutorInterface::class => get(AgentService::class),
    AgentRunHandler::class => create(AgentRunHandler::class)
        ->constructor(get(AgentRunExecutorInterface::class)),
    AgentController::class => create(AgentController::class)
        ->constructor(get(AgentService::class), get(JsonResponder::class)),

    TranslationFileManagerInterface::class => create(TranslationFileManager::class)
        ->constructor(
            get(TranslationPolicyValidator::class),
            get(SupportedLocalesRegistry::class),
            get(LocaleScaffoldService::class),
            get(FileBackup::class)
        ),
    SupportedLocalesRegistry::class => create(SupportedLocalesRegistry::class),
    LocaleScaffoldService::class => create(LocaleScaffoldService::class)
        ->constructor(get(SupportedLocalesRegistry::class)),
    UserAvatarService::class => create(UserAvatarService::class)
        ->constructor(
            get(MediaRepositoryInterface::class),
            get(AvatarImageProcessor::class),
            get(UploadPolicyEngine::class),
        ),
    AvatarImageProcessor::class => create(AvatarImageProcessor::class),
    TranslationPolicyValidator::class => create(TranslationPolicyValidator::class)
        ->constructor(get(SyntaxChecker::class)),
    TranslationController::class => create(TranslationController::class)
        ->constructor(
            get(TranslationFileManagerInterface::class),
            get(JsonResponder::class)
        ),
    TranslationMessageTreeParser::class => create(TranslationMessageTreeParser::class),
    RuntimeI18nOverridesService::class => create(RuntimeI18nOverridesService::class)
        ->constructor(
            get(TranslationMessageTreeParser::class),
            get(SupportedLocalesRegistry::class)
        ),
    I18nRuntimeController::class => create(I18nRuntimeController::class)
        ->constructor(
            get(RuntimeI18nOverridesService::class),
            get(SupportedLocalesRegistry::class),
            get(JsonResponder::class)
        ),

    WorkflowController::class => create(WorkflowController::class)
        ->constructor(
            get(OtpWorkflowService::class),
            get(JsonResponder::class)
        ),

    GettingStartedStatusService::class => create(GettingStartedStatusService::class)
        ->constructor(get(\PaginiumCMS\Core\Settings\Contracts\SettingsRepositoryInterface::class)),

    AdminCountsService::class => create(AdminCountsService::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(MediaRepositoryInterface::class),
            get(CommentsRepositoryInterface::class),
            get(MessageRepositoryInterface::class),
            get(NewsletterRepositoryInterface::class),
            get(BackupInterface::class),
            get(TrashService::class),
            get(UserRepository::class),
            get(FirewallService::class)
        ),
    ContentStorageStatsService::class => create(ContentStorageStatsService::class)
        ->constructor(get(FileReaderInterface::class)),

    CountsController::class => create(CountsController::class)
        ->constructor(
            get(AdminCountsService::class),
            get(JsonResponder::class)
        ),

    ValidationController::class => function ($container) {
        return new ValidationController(
            $container->get(JsonResponder::class),
            $container->get(PasswordPolicyInterface::class)
        );
    },

    UserController::class => create(UserController::class)
        ->constructor(
            get(UserRepository::class),
            get(UserAvatarService::class),
            get(SettingsRepositoryInterface::class),
            get(RoleRepository::class),
            get(RoleCatalogSeeder::class),
            get(Validator::class),
            get(PasswordPolicyInterface::class),
            get(JsonResponder::class),
            get(RegistrationService::class)
        ),

    // Revízny odtlačok obsahu (optimistické zamykanie / detekcia konfliktov – Iterácia 2)
    ContentRevision::class => create(ContentRevision::class),

    LocaleResolver::class => create(LocaleResolver::class)
        ->constructor(
            get(SupportedLocalesRegistry::class),
            get(SettingsRepositoryInterface::class)
        ),
    LocalizedContentNormalizer::class => create(LocalizedContentNormalizer::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    LocalizedContentApplicator::class => create(LocalizedContentApplicator::class),
    LocalizedContentValidator::class => create(LocalizedContentValidator::class)
        ->constructor(get(SupportedLocalesRegistry::class)),
    LocalizedContentWriter::class => create(LocalizedContentWriter::class)
        ->constructor(get(LocalizedContentNormalizer::class)),
    LocalizedContentMigrationService::class => create(LocalizedContentMigrationService::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(ContentRepositoryInterface::class),
            get(ContentIndexService::class),
            get(ContentCacheService::class),
            get(LocalizedContentNormalizer::class),
            get(LocalizedContentWriter::class),
            get(SettingsRepositoryInterface::class)
        ),

    // Log konfliktov obsahu (Iterácia 3) – flat-file data/conflicts.json
    ConflictLoggerInterface::class => create(ConflictLogger::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            'data/conflicts.json',
            200
        ),
    ConflictController::class => create(ConflictController::class)
        ->constructor(
            get(ConflictLoggerInterface::class),
            get(JsonResponder::class)
        ),

    // Auto-save koncepty (Iterácia 2) – oddelené flat-file úložisko data/drafts/
    DraftManagerInterface::class => create(DraftManager::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(ContentRepositoryInterface::class),
            'data/drafts'
        ),
    DraftController::class => create(DraftController::class)
        ->constructor(
            get(DraftManagerInterface::class),
            get(JsonResponder::class),
            get(ContentPathAclGuard::class)
        ),

    // Content cache (ChainedDriver via bootstrap CacheManager)
    ContentCacheService::class => create(ContentCacheService::class)
        ->constructor(get(CacheManager::class)),

    \PaginiumCMS\Core\Cache\AdminOverviewCacheSettings::class => create(\PaginiumCMS\Core\Cache\AdminOverviewCacheSettings::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    AdminOverviewCacheService::class => create(AdminOverviewCacheService::class)
        ->constructor(get(CacheManager::class), get(\PaginiumCMS\Core\Cache\AdminOverviewCacheSettings::class)),
    \PaginiumCMS\Core\Logging\Services\AdminExportArtifactStore::class => create(\PaginiumCMS\Core\Logging\Services\AdminExportArtifactStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(\PaginiumCMS\Core\FlatFile\Services\FileValidator::class)
        ),

    AdminOverviewCacheWarmer::class => create(AdminOverviewCacheWarmer::class)
        ->constructor(
            get(AdminOverviewCacheService::class),
            get(\PaginiumCMS\Core\AuditTrail\Services\AuditTrailService::class),
            get(\Psr\Container\ContainerInterface::class),
            get(\PaginiumCMS\Core\Performance\PerformanceGuardSettings::class),
            get(\PaginiumCMS\Core\Performance\PerformanceAggregator::class),
            get(\PaginiumCMS\Core\Performance\PerformanceBreachStore::class),
            get(\PaginiumCMS\Core\HybridEngine\QueryIndex\QueryIndexAdvisor::class),
            get(\PaginiumCMS\Core\Performance\AdminLoadHintResolver::class),
            get(\PaginiumCMS\Core\Performance\HostMetricsService::class),
            get(\PaginiumCMS\Core\Settings\Contracts\SettingsRepositoryInterface::class),
            get(\PaginiumCMS\Modules\ProjectPlanner\Contracts\ProjectPlanRepositoryInterface::class),
            get(\PaginiumCMS\Modules\ProjectPlanner\Services\ProjectPlanApiPresenter::class)
        ),
    \PaginiumCMS\Core\Cache\Contracts\AdminOverviewCacheWarmRunner::class => get(AdminOverviewCacheWarmer::class),

    CacheAdminService::class => create(CacheAdminService::class)
        ->constructor(
            get(CacheManager::class),
            get(ContentCacheService::class),
            dirname(__DIR__, 3) . '/storage/cache'
        ),

    CacheController::class => create(CacheController::class)
        ->constructor(
            get(CacheAdminService::class),
            get(SecurityLogger::class),
            get(JsonResponder::class)
        ),

    // Media module
    MediaUrlResolver::class => create(MediaUrlResolver::class),
    S3MediaFilesystemFactoryInterface::class => get(S3MediaFilesystemFactory::class),
    S3MediaFilesystemFactory::class => create(S3MediaFilesystemFactory::class),
    MediaStorageFactory::class => create(MediaStorageFactory::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(SettingsRepositoryInterface::class),
            get(OutboundUrlGuard::class),
            get(S3MediaFilesystemFactoryInterface::class),
            get(MediaUrlResolver::class)
        ),
    MediaStorageCapabilityProbe::class => create(MediaStorageCapabilityProbe::class)
        ->constructor(
            get(MediaStorageFactory::class),
            get(OutboundUrlGuard::class)
        ),
    MediaStorageProbeCommand::class => create(MediaStorageProbeCommand::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(MediaStorageFactory::class),
            get(MediaStorageCapabilityProbe::class)
        ),
    MediaMigrationJournalStore::class => create(MediaMigrationJournalStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    MediaMigrationService::class => create(MediaMigrationService::class)
        ->constructor(
            get(MediaRepositoryInterface::class),
            get(MediaStorageFactory::class),
            get(MediaStorageCapabilityProbe::class),
            get(MediaMigrationJournalStore::class),
            get(SettingsRepositoryInterface::class)
        ),
    MediaRegistryReconcileService::class => create(MediaRegistryReconcileService::class)
        ->constructor(
            get(MediaRepositoryInterface::class),
            get(FileReaderInterface::class),
        ),
    MediaReconcileCommand::class => create(MediaReconcileCommand::class)
        ->constructor(get(MediaRegistryReconcileService::class)),
    MediaMigrateCommand::class => create(MediaMigrateCommand::class)
        ->constructor(get(MediaMigrationService::class)),
    MediaMigrateVerifyCommand::class => create(MediaMigrateVerifyCommand::class)
        ->constructor(get(MediaMigrationService::class)),
    MediaMigrateRollbackCommand::class => create(MediaMigrateRollbackCommand::class)
        ->constructor(get(MediaMigrationService::class)),

    MediaImageOptimizer::class => create(MediaImageOptimizer::class),

    MediaOptimizePreviewStore::class => create(MediaOptimizePreviewStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),

    MediaRepositoryInterface::class => create(MediaRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(SettingsRepositoryInterface::class),
            get(UploadSecurityValidator::class),
            get(UploadPolicyEngine::class),
            get(MediaStorageFactory::class),
            get(MediaImageOptimizer::class),
            get(MediaOptimizePreviewStore::class),
            get(PolyglotUploadGuard::class)
        ),

    StockImageCatalog::class => create(StockImageCatalog::class),

    StockImageImporter::class => create(StockImageImporter::class)
        ->constructor(
            get(MediaRepositoryInterface::class),
            get(SettingsRepositoryInterface::class),
            get(StockImageCatalog::class),
            get(UploadPolicyEngine::class),
            get(OutboundUrlGuard::class)
        ),

    NavigationRepositoryInterface::class => create(NavigationRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    NavigationRichFieldValidator::class => create(NavigationRichFieldValidator::class),
    SecondaryNavigationRepository::class => create(SecondaryNavigationRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    NavigationController::class => create(NavigationController::class)
        ->constructor(
            get(NavigationRepositoryInterface::class),
            get(SecondaryNavigationRepository::class),
            get(NavigationRichFieldValidator::class),
            get(SettingsRepositoryInterface::class),
            get(JsonResponder::class)
        ),

    GalleryRepositoryInterface::class => create(GalleryRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    GalleryItemValidator::class => create(GalleryItemValidator::class),
    GalleryAdminController::class => create(GalleryAdminController::class)
        ->constructor(
            get(GalleryRepositoryInterface::class),
            get(GalleryItemValidator::class),
            get(JsonResponder::class)
        ),
    GalleryPublicController::class => create(GalleryPublicController::class)
        ->constructor(
            get(GalleryRepositoryInterface::class),
            get(JsonResponder::class)
        ),

    ProjectPlanDocumentValidator::class => create(ProjectPlanDocumentValidator::class),
    ProjectPlanProgressService::class => create(ProjectPlanProgressService::class),
    ProjectPlanApiPresenter::class => create(ProjectPlanApiPresenter::class)
        ->constructor(get(ProjectPlanProgressService::class)),
    ProjectPlanRepositoryInterface::class => create(ProjectPlanRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(ProjectPlanDocumentValidator::class)
        ),
    ProjectPlanController::class => create(ProjectPlanController::class)
        ->constructor(
            get(ProjectPlanRepositoryInterface::class),
            get(ProjectPlanApiPresenter::class),
            get(SettingsRepositoryInterface::class),
            get(AuditTrailService::class),
            get(AdminOverviewCacheService::class),
            get(JsonResponder::class)
        ),
    ProjectPlanContentSyncService::class => create(ProjectPlanContentSyncService::class)
        ->constructor(get(ProjectPlanRepositoryInterface::class)),
    ProjectPlanHookRegistrar::class => create(ProjectPlanHookRegistrar::class)
        ->constructor(
            get(HookManager::class),
            get(ProjectPlanContentSyncService::class)
        ),

    CommentsRepositoryInterface::class => create(CommentsRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    CommentPolicyResolver::class => create(CommentPolicyResolver::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(ContentRepositoryInterface::class),
            get(CommentSpamHeuristicService::class)
        ),
    DisposableEmailDomainList::class => create(DisposableEmailDomainList::class),
    CommentSubmissionVelocityStore::class => create(CommentSubmissionVelocityStore::class),
    CommentSpamHeuristicService::class => create(CommentSpamHeuristicService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(DisposableEmailDomainList::class),
            get(CommentSubmissionVelocityStore::class)
        ),
    CommentsController::class => create(CommentsController::class)
        ->constructor(
            get(CommentsRepositoryInterface::class),
            get(SettingsRepositoryInterface::class),
            get(CommentPolicyResolver::class),
            get(Validator::class),
            get(OtpWorkflowService::class),
            get(JsonResponder::class),
            get(DeskInboxService::class),
            get(VisitorEmailGuard::class)
        ),

    MessageRepositoryInterface::class => create(MessageRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    ContactController::class => create(ContactController::class)
        ->constructor(
            get(Validator::class),
            get(JsonResponder::class),
            get(MessageDeskService::class),
            get(VisitorEmailGuard::class),
            get(VisitorPhoneGuard::class)
        ),
    VisitorPhoneGuard::class => create(VisitorPhoneGuard::class),
    MessageRoutingStore::class => create(MessageRoutingStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    MessageDeskService::class => create(MessageDeskService::class)
        ->constructor(
            get(MessageRepositoryInterface::class),
            get(MessageRoutingStore::class),
            get(TeamRepository::class),
            get(UserRepository::class),
            get(NotificationService::class),
            get(VisitorReplyMailer::class)
        ),
    ReplyMailboxResolver::class => create(ReplyMailboxResolver::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(TeamRepository::class)
        ),
    VisitorReplyMailer::class => create(VisitorReplyMailer::class)
        ->constructor(
            get(ReplyMailboxResolver::class),
            get(NotificationService::class)
        ),
    VisitorEmailGuard::class => create(VisitorEmailGuard::class)
        ->constructor(
            get(DisposableEmailDomainList::class)
        ),
    \PaginiumCMS\Core\Content\Services\ContentEditorialDeskService::class => create(
        \PaginiumCMS\Core\Content\Services\ContentEditorialDeskService::class
    )
        ->constructor(
            get(\PaginiumCMS\Core\Content\Services\ContentEditorialReviewService::class),
            get(ContentIndexService::class),
            get(SettingsRepositoryInterface::class)
        ),
    DeskInboxService::class => create(DeskInboxService::class)
        ->constructor(
            get(MessageDeskService::class),
            get(CommentsRepositoryInterface::class),
            get(TeamRepository::class),
            get(\PaginiumCMS\Core\Content\Services\ContentEditorialDeskService::class),
            get(VisitorReplyMailer::class)
        ),
    PaginiumCMS\Modules\Newsletter\Support\NewsletterUnsubscribeToken::class => function () {
        $appKey = getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? null);

        return new PaginiumCMS\Modules\Newsletter\Support\NewsletterUnsubscribeToken(
            is_string($appKey) ? $appKey : null
        );
    },
    PaginiumCMS\Modules\Newsletter\Services\NewsletterLinkBuilder::class => create(PaginiumCMS\Modules\Newsletter\Services\NewsletterLinkBuilder::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Support\NewsletterUnsubscribeToken::class)
        ),
    PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class => create(PaginiumCMS\Modules\Newsletter\Services\NewsletterRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Support\NewsletterUnsubscribeToken::class)
        ),
    PaginiumCMS\Modules\Newsletter\Services\NewsletterSubscribeService::class => create(PaginiumCMS\Modules\Newsletter\Services\NewsletterSubscribeService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterMailService::class),
            get(Validator::class)
        ),
    PaginiumCMS\Modules\Newsletter\Services\NewsletterSendStateStore::class => create(PaginiumCMS\Modules\Newsletter\Services\NewsletterSendStateStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    PaginiumCMS\Modules\Newsletter\Services\NewsletterMailService::class => create(PaginiumCMS\Modules\Newsletter\Services\NewsletterMailService::class)
        ->constructor(
            get(\PaginiumCMS\Core\Notification\NotificationService::class),
            get(SettingsRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class),
            get(\PaginiumCMS\Core\FlatFile\Contracts\ContentRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterSendStateStore::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterLinkBuilder::class)
        ),
    PaginiumCMS\Modules\Newsletter\Services\NewsletterHookRegistrar::class => create(PaginiumCMS\Modules\Newsletter\Services\NewsletterHookRegistrar::class)
        ->constructor(
            get(HookManager::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterMailService::class)
        ),
    PaginiumCMS\Http\Controllers\Admin\NewsletterAdminController::class => create(PaginiumCMS\Http\Controllers\Admin\NewsletterAdminController::class)
        ->constructor(
            get(PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterMailService::class),
            get(Validator::class),
            get(JsonResponder::class)
        ),
    PaginiumCMS\Http\Controllers\Newsletter\NewsletterController::class => create(PaginiumCMS\Http\Controllers\Newsletter\NewsletterController::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterSubscribeService::class),
            get(PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class),
            get(JsonResponder::class)
        ),
    PaginiumCMS\Http\Controllers\Maintenance\MaintenanceController::class => create(PaginiumCMS\Http\Controllers\Maintenance\MaintenanceController::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(PaginiumCMS\Modules\Newsletter\Services\NewsletterSubscribeService::class),
            get(MessageRepositoryInterface::class),
            get(Validator::class),
            get(JsonResponder::class)
        ),
    MessageController::class => create(MessageController::class)
        ->constructor(
            get(MessageRepositoryInterface::class),
            get(JsonResponder::class),
            get(MessageDeskService::class)
        ),

    GitHubService::class => function ($container) {
        return new GitHubService(
            $container->get(FileReaderInterface::class),
            $container->get(FileWriterInterface::class),
            [
                'token' => getenv('GITHUB_TOKEN') ?: ($_ENV['GITHUB_TOKEN'] ?? ''),
                'repo' => getenv('GITHUB_REPO') ?: ($_ENV['GITHUB_REPO'] ?? ''),
                'branch' => getenv('GITHUB_BRANCH') ?: ($_ENV['GITHUB_BRANCH'] ?? 'main'),
                'enabled' => filter_var(getenv('GITHUB_ENABLED') ?: ($_ENV['GITHUB_ENABLED'] ?? 'false'), FILTER_VALIDATE_BOOLEAN),
                'auto_sync' => filter_var(getenv('GITHUB_AUTO_SYNC') ?: ($_ENV['GITHUB_AUTO_SYNC'] ?? 'false'), FILTER_VALIDATE_BOOLEAN),
                'content_path' => getenv('GITHUB_CONTENT_PATH') ?: ($_ENV['GITHUB_CONTENT_PATH'] ?? 'content'),
            ]
        );
    },
    GitHubController::class => create(GitHubController::class)
        ->constructor(
            get(GitHubService::class),
            get(JsonResponder::class)
        ),

    // === Blok: Systém zamykania obsahu (Iterácia 1) ===
    // Flat-file manažér zámkov (data/locks.json), TTL 300 s = auto-release po 5 min.
    LockManagerInterface::class => create(LockManager::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(LoggerInterface::class),
            'data/locks.json',
            300
        ),
    LockController::class => create(LockController::class)
        ->constructor(
            get(LockManagerInterface::class),
            get(JsonResponder::class)
        ),

    // Developer Mode gate + offline tokens
    DevTokenRegistry::class => create(DevTokenRegistry::class),
    DevTokenGenerator::class => function () {
        $secret = (string) (getenv('DEV_UNLOCK_SECRET') ?: ($_ENV['DEV_UNLOCK_SECRET'] ?? ''));

        if ($secret === '') {
            $appEnv = (string) (getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'development'));
            $localEnvs = ['testing', 'test', 'development', 'local'];

            // Fail-closed (audit 2026-07-22): predvídateľný fallback secret sa
            // použije IBA v explicitných lokálnych/testovacích prostrediach.
            // Predtým stačil APP_DEBUG=true (default!) → riziko v produkcii.
            //
            // Mimo lokál/test necháme secret PRÁZDNY. DevTokenGenerator je
            // fail-closed pri použití (isConfigured()===false → generate()
            // vyhodí, validate()/verifyStructure() vrátia „nie je nastavený"),
            // takže dev-unlock je bezpečne vypnutý a NIE je predvídateľný.
            // Nevyhadzujeme výnimku vo factory – rozbila by boot kontajnera
            // (developer routy resolvujú generator už pri registrácii).
            if (in_array($appEnv, $localEnvs, true)) {
                $secret = 'paginium-local-dev-unlock-secret';
            }
        }

        return new DevTokenGenerator($secret);
    },
    DeveloperModeGate::class => create(DeveloperModeGate::class)
        ->constructor(
            get(DevTokenGenerator::class),
            get(DevTokenRegistry::class),
            get(UserRepository::class)
        ),
    DeveloperLogger::class => create(DeveloperLogger::class),
    DeveloperModeMiddleware::class => create(DeveloperModeMiddleware::class)
        ->constructor(get(DeveloperModeGate::class)),

    EditorComponentRegistry::class => create(EditorComponentRegistry::class)
        ->constructor(get(PluginManagerInterface::class)),
    EditorProfileService::class => create(EditorProfileService::class)
        ->constructor(get(SettingsRepositoryInterface::class), get(EditorComponentRegistry::class)),
    HtmlSafeShortcode::class => create(HtmlSafeShortcode::class),
    ExternalEmbedShortcode::class => create(ExternalEmbedShortcode::class),
    TrustedHtmlPurifier::class => create(TrustedHtmlPurifier::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    TrustedHtmlContentService::class => create(TrustedHtmlContentService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(\PaginiumCMS\Modules\Security\Contracts\AuthorizationInterface::class),
            get(TrustedHtmlPurifier::class),
            get(HtmlSafeShortcode::class),
        ),
    \PaginiumCMS\Core\Editor\Services\TrustedContentDetector::class => create(
        \PaginiumCMS\Core\Editor\Services\TrustedContentDetector::class
    ),
    \PaginiumCMS\Core\Editor\Services\TrustedContentAuditLogger::class => create(
        \PaginiumCMS\Core\Editor\Services\TrustedContentAuditLogger::class
    )
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(\PaginiumCMS\Core\Editor\Services\TrustedContentDetector::class),
            get(SecurityAuditStore::class),
        ),
    ExternalEmbedContentService::class => create(ExternalEmbedContentService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(\PaginiumCMS\Modules\Security\Contracts\AuthorizationInterface::class),
            get(ExternalEmbedShortcode::class),
        ),
    EditorContentValidator::class => create(EditorContentValidator::class)
        ->constructor(
            get(EditorProfileService::class),
            get(EditorComponentRegistry::class),
            get(TrustedHtmlContentService::class),
            get(ExternalEmbedContentService::class),
            get(HtmlSafeShortcode::class),
        ),

    BlogAuthorSettings::class => create(BlogAuthorSettings::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(\PaginiumCMS\Modules\Security\Services\UserRepository::class),
        ),

    \PaginiumCMS\Core\Content\Services\NewsArchivePolicy::class => create(
        \PaginiumCMS\Core\Content\Services\NewsArchivePolicy::class
    )
        ->constructor(get(SettingsRepositoryInterface::class)),

    \PaginiumCMS\Core\Content\Services\ContentNewsArchiveService::class => create(
        \PaginiumCMS\Core\Content\Services\ContentNewsArchiveService::class
    )
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(\PaginiumCMS\Core\Content\Services\NewsArchivePolicy::class),
            get(ContentVersioningService::class),
            get(ContentCacheService::class),
        ),

    BlogTagFacetService::class => create(BlogTagFacetService::class)
        ->constructor(get(SettingsRepositoryInterface::class)),

    BlogSidebarService::class => create(BlogSidebarService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(ContentRepositoryInterface::class),
            get(ReporterInterface::class),
            get(CategoryRepository::class),
            get(CategoryCatalogSeeder::class),
            get(\PaginiumCMS\Core\Content\Services\NewsArchivePolicy::class),
            get(BlogTagFacetService::class),
        ),

    CategoryRepository::class => create(CategoryRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
        ),

    CategoryCatalogSeeder::class => create(CategoryCatalogSeeder::class)
        ->constructor(get(CategoryRepository::class)),

    CategoriesController::class => create(CategoriesController::class)
        ->constructor(
            get(CategoryRepository::class),
            get(CategoryCatalogSeeder::class),
            get(JsonResponder::class),
        ),

    BlogSidebarController::class => create(BlogSidebarController::class)
        ->constructor(
            get(BlogSidebarService::class),
            get(ContentCacheService::class),
            get(JsonResponder::class),
            get(SettingsRepositoryInterface::class),
        ),

    // HTTP controllers
    ContentController::class => create(ContentController::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(ContentVersioningService::class),
            get(ContentCacheService::class),
            get(ContentRevision::class),
            get(ConflictLoggerInterface::class),
            get(JsonResponder::class),
            get(SettingsRepositoryInterface::class),
            get(AuthenticationInterface::class),
            get(OtpWorkflowService::class),
            get(DynamicValidator::class),
            get(EditorContentValidator::class),
            get(TrustedHtmlContentService::class),
            get(\PaginiumCMS\Core\Editor\Services\TrustedContentAuditLogger::class),
            get(ContentPathAclGuard::class),
            get(HookEmitter::class),
            get(LocaleResolver::class),
            get(LocalizedContentNormalizer::class),
            get(LocalizedContentApplicator::class),
            get(LocalizedContentValidator::class),
            get(LocalizedContentWriter::class),
            get(BlogAuthorSettings::class),
            get(ContentDuplicationService::class),
            get(ContentBulkTagService::class),
            get(ContentStalenessService::class),
            get(BlogSidebarService::class),
            get(\PaginiumCMS\Core\Content\Services\ContentEditorialReviewService::class),
            get(\PaginiumCMS\Core\Content\Services\ContentNewsArchiveService::class),
            get(\PaginiumCMS\Core\Content\Services\NewsArchivePolicy::class),
            get(BlogTagFacetService::class),
        ),
    \PaginiumCMS\Core\Content\Services\ContentEditorialReviewService::class => create(
        \PaginiumCMS\Core\Content\Services\ContentEditorialReviewService::class
    )
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(TeamRepository::class),
            get(ProjectPlanRepositoryInterface::class)
        ),
    \PaginiumCMS\Core\Content\Services\ContentInternalLinkCheckService::class => create(
        \PaginiumCMS\Core\Content\Services\ContentInternalLinkCheckService::class
    )
        ->constructor(get(ContentRepositoryInterface::class)),
    \PaginiumCMS\Core\Content\Services\ContentEditorialReviewNotificationService::class => create(
        \PaginiumCMS\Core\Content\Services\ContentEditorialReviewNotificationService::class
    )
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(TeamRepository::class),
            get(IncidentNotifier::class),
            get(\PaginiumCMS\Core\Content\Services\ContentEditorialReviewService::class)
        ),
    \PaginiumCMS\Core\Content\Services\ContentEditorialReviewHookRegistrar::class => create(
        \PaginiumCMS\Core\Content\Services\ContentEditorialReviewHookRegistrar::class
    )
        ->constructor(
            get(HookManager::class),
            get(\PaginiumCMS\Core\Content\Services\ContentEditorialReviewService::class),
            get(\PaginiumCMS\Core\Content\Services\ContentEditorialReviewNotificationService::class)
        ),
    AdvancedSearchService::class => create(AdvancedSearchService::class)
        ->constructor(
            get(QueryIndexInterface::class),
            get(\PaginiumCMS\Modules\Media\Contracts\MediaRepositoryInterface::class)
        ),
    SearchController::class => create(SearchController::class)
        ->constructor(
            get(ContentIndexService::class),
            get(ContentRepositoryInterface::class),
            get(AdvancedSearchService::class),
            get(AuthenticationInterface::class),
            get(JsonResponder::class)
        ),
    EditorialCalendarController::class => create(EditorialCalendarController::class)
        ->constructor(
            get(ContentIndexService::class),
            get(QueryIndexInterface::class),
            get(ContentRepositoryInterface::class),
            get(ContentPathAclGuard::class),
            get(JsonResponder::class)
        ),
    ContentMetaController::class => create(ContentMetaController::class)
        ->constructor(
            get(ContentMetaGenerator::class),
            get(ContentBodyRenderer::class),
            get(SettingsRepositoryInterface::class),
            get(JsonResponder::class),
            get(\PaginiumCMS\Core\Content\Services\ContentInternalLinkCheckService::class)
        ),
    MediaController::class => create(MediaController::class)
        ->constructor(
            get(MediaRepositoryInterface::class),
            get(StockImageCatalog::class),
            get(StockImageImporter::class),
            get(JsonResponder::class),
            get(ContentPathAclGuard::class),
            get(ContentMediaReferenceRewriter::class),
            get(ContentCacheService::class),
        ),

    // Code editor / versioning / audit (auto-discovered admin routes)
    ConfigManager::class => create(ConfigManager::class),
    EventDispatcher::class => create(EventDispatcher::class),
    PluginHealthStore::class => create(PluginHealthStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            'data/plugins/health.json'
        ),
    PluginCapabilityAuditor::class => create(PluginCapabilityAuditor::class)
        ->constructor(get(SecurityAuditStore::class)),
    SafeHookRunner::class => create(SafeHookRunner::class)
        ->constructor(
            get(PluginRegistry::class),
            get(PluginHealthStore::class),
            get(SecurityAuditStore::class),
            SafeHookRunner::DEFAULT_TIME_BUDGET_MS,
            SafeHookRunner::DEFAULT_MEMORY_BUDGET_BYTES,
            SafeHookRunner::DEFAULT_FAILURE_THRESHOLD
        ),
    HookManager::class => create(HookManager::class)
        ->constructor(get(SafeHookRunner::class)),
    HookEmitter::class => create(HookEmitter::class)
        ->constructor(get(HookManager::class)),
    ExtensionManifestValidator::class => create(ExtensionManifestValidator::class),
    PluginCapabilityBroker::class => create(PluginCapabilityBroker::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(MediaRepositoryInterface::class),
            get(PluginCapabilityAuditor::class)
        ),
    UntrustedPolicyScanner::class => create(UntrustedPolicyScanner::class)
        ->constructor(get(CodePolicyEngineInterface::class)),
    PluginPolicyScanner::class => create(PluginPolicyScanner::class)
        ->constructor(get(UntrustedPolicyScanner::class)),
    PluginRegistry::class => create(PluginRegistry::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            'data/plugins.json'
        ),
    PluginCapabilityUsageScanner::class => create(PluginCapabilityUsageScanner::class),
    PluginScanService::class => create(PluginScanService::class)
        ->constructor(
            get(PluginPolicyScanner::class),
            get(ExtensionManifestValidator::class),
            get(PluginCapabilityUsageScanner::class)
        ),
    PluginScaffoldService::class => create(PluginScaffoldService::class)
        ->constructor(dirname(__DIR__, 2) . '/Extensions'),
    PluginCreateCommand::class => create(PluginCreateCommand::class)
        ->constructor(
            get(PluginScaffoldService::class),
            get(PluginScanService::class)
        ),
    PluginScanCommand::class => create(PluginScanCommand::class)
        ->constructor(
            get(PluginScanService::class),
            dirname(__DIR__, 2) . '/Extensions'
        ),
    PluginImporter::class => create(PluginImporter::class)
        ->constructor(
            get(PluginRegistry::class),
            get(PluginScanService::class),
            dirname(__DIR__, 2) . '/Extensions',
            dirname(__DIR__, 2) . '/Routes/extensions',
            dirname(__DIR__, 4) . '/frontend/src/extensions',
            dirname(__DIR__, 4)
        ),
    PluginManagerInterface::class => create(PluginManager::class)
        ->constructor(
            get(PluginRegistry::class),
            get(PluginImporter::class),
            get(HookManager::class),
            get(HookEmitter::class),
            get(ExtensionManifestValidator::class),
            get(PluginCapabilityBroker::class),
            get(PluginHealthStore::class),
            dirname(__DIR__, 2) . '/Extensions',
            dirname(__DIR__, 2) . '/Routes/extensions',
            dirname(__DIR__, 4) . '/frontend/src/extensions'
        ),
    ExtensionsController::class => create(ExtensionsController::class)
        ->constructor(
            get(PluginManagerInterface::class),
            get(JsonResponder::class),
            get(UploadPolicyEngine::class)
        ),
    ShortcodeRegistry::class => create(ShortcodeRegistry::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            'data/shortcodes/registry.json'
        ),
    ShortcodeDefinitionPolicy::class => create(ShortcodeDefinitionPolicy::class),
    ShortcodeDefinitionManager::class => create(ShortcodeDefinitionManager::class)
        ->constructor(
            get(ShortcodeDefinitionPolicy::class),
            get(CodePolicyEngineInterface::class),
            get(ShortcodeRegistry::class),
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    WidgetDefinitionPolicy::class => create(WidgetDefinitionPolicy::class),
    WidgetDefinitionRepository::class => create(WidgetDefinitionRepository::class)
        ->constructor(
            get(WidgetDefinitionPolicy::class),
            get(CodePolicyEngineInterface::class),
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    FormDefinitionPolicy::class => create(FormDefinitionPolicy::class),
    FormDefinitionRepository::class => create(FormDefinitionRepository::class)
        ->constructor(
            get(FormDefinitionPolicy::class),
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    FormEmbedRenderer::class => create(FormEmbedRenderer::class)
        ->constructor(get(FormDefinitionRepository::class)),
    PublicFormService::class => create(PublicFormService::class)
        ->constructor(
            get(FormDefinitionRepository::class),
            get(Validator::class),
            get(MessageDeskService::class),
            get(VisitorEmailGuard::class)
        ),
    WidgetCatalog::class => create(WidgetCatalog::class)
        ->constructor(
            get(WidgetDefinitionRepository::class),
            get(FormEmbedRenderer::class),
            get(PublicChatSettings::class)
        ),
    LatestPublishedArticlesProvider::class => create(LatestPublishedArticlesProvider::class)
        ->constructor(get(ContentIndexService::class)),
    ShortcodeExpanderService::class => create(ShortcodeExpanderService::class)
        ->constructor(
            get(ShortcodeRegistry::class),
            get(FileReaderInterface::class),
            get(ContentSecuritySanitizer::class),
            get(SnippetRepository::class),
            get(WidgetCatalog::class),
            get(GalleryRepositoryInterface::class),
            get(LatestPublishedArticlesProvider::class),
            get(MediaRepositoryInterface::class),
            get(FormEmbedRenderer::class)
        ),
    SnippetRegistry::class => create(SnippetRegistry::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            'data/snippets/registry.json'
        ),
    SnippetRepository::class => create(SnippetRepository::class)
        ->constructor(
            get(SnippetRegistry::class),
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(ContentSecuritySanitizer::class)
        ),
    SnippetReferenceScanner::class => create(SnippetReferenceScanner::class)
        ->constructor(get(FileReaderInterface::class)),
    SnippetInvalidationService::class => create(SnippetInvalidationService::class)
        ->constructor(
            get(SnippetReferenceScanner::class),
            get(ContentCacheService::class)
        ),
    SnippetCatalogSeeder::class => create(SnippetCatalogSeeder::class)
        ->constructor(
            get(SnippetRepository::class),
            get(SnippetRegistry::class)
        ),
    SnippetController::class => create(SnippetController::class)
        ->constructor(
            get(SnippetRepository::class),
            get(SnippetCatalogSeeder::class),
            get(SnippetInvalidationService::class),
            get(ShortcodeExpanderService::class),
            get(JsonResponder::class)
        ),
    ShortcodeCatalogSeeder::class => create(ShortcodeCatalogSeeder::class)
        ->constructor(
            get(ShortcodeDefinitionManager::class),
            get(ShortcodeRegistry::class),
            get(ContentCacheService::class)
        ),
    ShortcodeController::class => create(ShortcodeController::class)
        ->constructor(
            get(ShortcodeDefinitionManager::class),
            get(ShortcodeCatalogSeeder::class),
            get(ContentCacheService::class),
            get(ShortcodeExpanderService::class),
            get(JsonResponder::class)
        ),
    WidgetController::class => create(WidgetController::class)
        ->constructor(
            get(WidgetCatalog::class),
            get(WidgetDefinitionRepository::class),
            get(ContentCacheService::class),
            get(JsonResponder::class)
        ),
    TeamRepository::class => create(TeamRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    TeamController::class => create(TeamController::class)
        ->constructor(
            get(TeamRepository::class),
            get(UserRepository::class),
            get(JsonResponder::class),
            get(SettingsRepositoryInterface::class)
        ),
    EventRepository::class => create(EventRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    EventController::class => create(EventController::class)
        ->constructor(
            get(EventRepository::class),
            get(JsonResponder::class)
        ),
    TimeEntryRepository::class => create(TimeEntryRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    TimeEntryController::class => create(TimeEntryController::class)
        ->constructor(
            get(TimeEntryRepository::class),
            get(EventRepository::class),
            get(ProjectPlanRepositoryInterface::class),
            get(ContentRepositoryInterface::class),
            get(JsonResponder::class)
        ),
    ComingSoonRepository::class => create(ComingSoonRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    ComingSoonController::class => create(ComingSoonController::class)
        ->constructor(
            get(ComingSoonRepository::class),
            get(ContentRepositoryInterface::class),
            get(JsonResponder::class)
        ),
    SupportKanbanRepository::class => create(SupportKanbanRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    SupportKanbanController::class => create(SupportKanbanController::class)
        ->constructor(
            get(SupportKanbanRepository::class),
            get(TeamRepository::class),
            get(UserRepository::class),
            get(JsonResponder::class)
        ),
    TeamKanbanAccess::class => create(TeamKanbanAccess::class)
        ->constructor(get(TeamRepository::class)),
    TeamKanbanController::class => create(TeamKanbanController::class)
        ->constructor(
            get(SupportKanbanRepository::class),
            get(TeamKanbanAccess::class),
            get(UserRepository::class),
            get(JsonResponder::class)
        ),
    MailboxSecretRepository::class => create(MailboxSecretRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(\PaginiumCMS\Core\Security\Services\EncryptionService::class)
        ),
    MailClientStateRepository::class => create(MailClientStateRepository::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    DomainMailService::class => create(DomainMailService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(MailboxSecretRepository::class),
            get(SecurityAuditStore::class),
            get(MailClientStateRepository::class),
            get(FileReaderInterface::class)
        ),
    MailController::class => create(MailController::class)
        ->constructor(
            get(DomainMailService::class),
            get(JsonResponder::class)
        ),
    SocialAccountLinkProbe::class => create(SocialAccountLinkProbe::class)
        ->constructor(get(OutboundUrlGuard::class)),
    AccountController::class => create(AccountController::class)
        ->constructor(
            get(UserRepository::class),
            get(UserAvatarService::class),
            get(SessionManager::class),
            get(AuthorizationInterface::class),
            get(Validator::class),
            get(JsonResponder::class),
            get(SocialAccountLinkProbe::class),
            get(PublishedStaffDirectory::class),
            get(StaffPresenceStore::class),
            get(DeskInboxService::class)
        ),
    StaffPresenceStore::class => create(StaffPresenceStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    PublishedStaffDirectory::class => create(PublishedStaffDirectory::class)
        ->constructor(
            get(UserRepository::class),
            get(TeamRepository::class),
            get(StaffPresenceStore::class)
        ),
    StaffDirectoryController::class => create(StaffDirectoryController::class)
        ->constructor(
            get(PublishedStaffDirectory::class),
            get(JsonResponder::class),
            get(UserRepository::class),
            get(MessageDeskService::class),
            get(Validator::class),
            get(VisitorEmailGuard::class)
        ),
    StaffChatRateLimitMiddleware::class => create(StaffChatRateLimitMiddleware::class)
        ->constructor(get(CacheManager::class), ClientIpResolver::trustedProxiesFromEnv()),
    RegistrationOptionsStore::class => create(RegistrationOptionsStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(RoleRepository::class)
        ),
    RegistrationService::class => create(RegistrationService::class)
        ->constructor(
            get(RegistrationOptionsStore::class),
            get(TeamRepository::class),
            get(UserRepository::class),
            get(NotificationService::class)
        ),
    TeamChatStore::class => create(TeamChatStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(TeamRepository::class),
            get(UploadPolicyEngine::class),
            get(SettingsRepositoryInterface::class)
        ),
    TeamChatRateLimitMiddleware::class => create(TeamChatRateLimitMiddleware::class)
        ->constructor(get(CacheManager::class), ClientIpResolver::trustedProxiesFromEnv()),
    TeamChatController::class => create(TeamChatController::class)
        ->constructor(
            get(TeamChatStore::class),
            get(JsonResponder::class)
        ),
    RegistrationOptionsController::class => create(RegistrationOptionsController::class)
        ->constructor(
            get(RegistrationOptionsStore::class),
            get(RoleRepository::class),
            get(JsonResponder::class)
        ),
    RegistrationInviteStore::class => create(RegistrationInviteStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class)
        ),
    RegistrationInviteService::class => create(RegistrationInviteService::class)
        ->constructor(
            get(RegistrationInviteStore::class),
            get(UserRepository::class),
            get(TeamRepository::class),
            get(VisitorEmailGuard::class),
            get(SettingsRepositoryInterface::class),
            get(NotificationService::class)
        ),
    RegistrationInvitesController::class => create(RegistrationInvitesController::class)
        ->constructor(
            get(RegistrationInviteService::class),
            get(JsonResponder::class)
        ),
    InviteRegisterRateLimitMiddleware::class => create(InviteRegisterRateLimitMiddleware::class)
        ->constructor(get(CacheManager::class), ClientIpResolver::trustedProxiesFromEnv()),
    ThemeManifestValidator::class => create(ThemeManifestValidator::class),
    ThemeRegistry::class => create(ThemeRegistry::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            'data/themes.json'
        ),
    ThemeImporter::class => create(ThemeImporter::class)
        ->constructor(
            get(ThemeRegistry::class),
            get(UntrustedPolicyScanner::class),
            get(ThemeManifestValidator::class),
            get(ThemeScriptIntegrityService::class),
            dirname(__DIR__, 3) . '/resources/views/themes',
            dirname(__DIR__, 4) . '/frontend/src/themes',
            dirname(__DIR__, 4)
        ),
    ThemeStarterPackageService::class => create(ThemeStarterPackageService::class)
        ->constructor(dirname(__DIR__, 3) . '/resources/theme-packages'),
    ThemeCatalogSeeder::class => create(ThemeCatalogSeeder::class)
        ->constructor(
            get(ThemeRegistry::class),
            dirname(__DIR__, 3) . '/resources/theme-packages',
            dirname(__DIR__, 3) . '/resources/views/themes'
        ),
    ThemeRuntimeService::class => create(ThemeRuntimeService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(ThemeRegistry::class),
            get(ContentCacheService::class),
            dirname(__DIR__, 3) . '/resources/views/themes',
            get(ThemeScriptIntegrityService::class)
        ),
    ThemeScriptIntegrityService::class => create(ThemeScriptIntegrityService::class)
        ->constructor(dirname(__DIR__, 3) . '/resources/views/themes'),
    CspScriptSrcContributorInterface::class => create(ThemeCspScriptSrcContributor::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(ThemeRuntimeService::class),
            get(ThemeScriptIntegrityService::class)
        ),
    PlaygroundSettings::class => create(PlaygroundSettings::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(DemoMode::class)
        ),
    CspDirectiveContributorInterface::class => get(PlaygroundSettings::class),
    PlaygroundPackRegistry::class => create(PlaygroundPackRegistry::class)
        ->constructor(
            dirname(__DIR__, 2) . '/Modules/Playground/Resources/packs',
            dirname(__DIR__, 4) . '/data/playground-packs.json',
            get(PlaygroundSettings::class)
        ),
    PlaygroundArchiveDownloaderInterface::class => create(PlaygroundArchiveDownloader::class)
        ->constructor(get(OutboundUrlGuard::class)),
    PlaygroundPackGitImporter::class => create(PlaygroundPackGitImporter::class)
        ->constructor(
            get(PlaygroundSettings::class),
            get(PlaygroundPackRegistry::class),
            get(PlaygroundArchiveDownloaderInterface::class),
            get(ZipEntryGuard::class),
            get(UntrustedPolicyScanner::class),
            get(SettingsRepositoryInterface::class)
        ),
    PlaygroundController::class => create(PlaygroundController::class)
        ->constructor(
            get(PlaygroundSettings::class),
            get(PlaygroundPackRegistry::class),
            get(PlaygroundPackGitImporter::class),
            get(JsonResponder::class)
        ),
    ThemeAssetController::class => create(ThemeAssetController::class)
        ->constructor(
            dirname(__DIR__, 3) . '/resources/views/themes',
            get(SettingsRepositoryInterface::class),
            get(ThemeRuntimeService::class),
            get(ThemeScriptIntegrityService::class)
        ),
    ThemeManager::class => create(ThemeManager::class)
        ->constructor(
            get(ThemeRegistry::class),
            get(ThemeImporter::class),
            get(ThemeRuntimeService::class),
            get(ThemeCatalogSeeder::class),
            dirname(__DIR__, 3) . '/resources/views/themes',
            dirname(__DIR__, 4) . '/frontend/src/themes'
        ),
    ThemesController::class => create(ThemesController::class)
        ->constructor(
            get(ThemeManager::class),
            get(ThemeStarterPackageService::class),
            get(JsonResponder::class),
            get(UploadPolicyEngine::class)
        ),
    ThemeStudioService::class => create(ThemeStudioService::class)
        ->constructor(
            dirname(__DIR__, 3) . '/resources/views/themes',
            get(LoggerInterface::class)
        ),
    ThemeStudioValidator::class => create(ThemeStudioValidator::class)
        ->constructor(
            get(ThemeStudioService::class),
            get(CodePolicyEngineInterface::class),
            get(ThemeManifestValidator::class),
            get(UntrustedMarkupScanner::class),
            get(LoggerInterface::class)
        ),
    ThemeStudioPreviewService::class => create(ThemeStudioPreviewService::class)
        ->constructor(
            get(ThemeStudioService::class),
            get(ThemeStudioValidator::class),
            get(ContentSecuritySanitizer::class),
            get(LoggerInterface::class)
        ),
    ThemeStudioNormalizeService::class => create(ThemeStudioNormalizeService::class)
        ->constructor(
            get(ThemeStudioService::class),
            get(ThemeStudioValidator::class),
            get(ThemeScriptIntegrityService::class),
            get(LoggerInterface::class)
        ),
    ThemeStudioPersistService::class => create(ThemeStudioPersistService::class)
        ->constructor(
            get(ThemeStudioService::class),
            get(ThemeStudioValidator::class),
            get(ThemeManifestValidator::class),
            get(ThemeScriptIntegrityService::class),
            get(ThemeRegistry::class),
            dirname(__DIR__, 4) . '/frontend/src/themes',
            get(DeveloperModeGate::class),
            get(LoggerInterface::class)
        ),
    ThemeStudioController::class => create(ThemeStudioController::class)
        ->constructor(
            get(ThemeStudioService::class),
            get(ThemeStudioValidator::class),
            get(ThemeStudioPreviewService::class),
            get(ThemeStudioNormalizeService::class),
            get(ThemeStudioPersistService::class),
            get(JsonResponder::class)
        ),
    DeveloperMode::class => create(DeveloperMode::class)
        ->constructor(
            get(ConfigManager::class),
            get(EventDispatcher::class),
            get(DeveloperModeGate::class),
            get(DeveloperLogger::class)
        ),
    CodeEditorLogger::class => create(CodeEditorLogger::class)
        ->constructor(get(LoggerInterface::class), get(DeveloperMode::class)),
    SyntaxChecker::class => create(SyntaxChecker::class),
    SecurityScanner::class => create(SecurityScanner::class),
    UntrustedMarkupScanner::class => create(UntrustedMarkupScanner::class),
    CodePolicyEngineInterface::class => create(CodePolicyEngine::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(SyntaxChecker::class),
            get(SecurityScanner::class),
            get(UntrustedMarkupScanner::class)
        ),
    FileBackup::class => create(FileBackup::class),
    CodeEditorManager::class => create(CodeEditorManager::class)
        ->constructor(
            get(SyntaxChecker::class),
            get(FileBackup::class),
            get(CodeEditorLogger::class),
            get(CodePolicyEngineInterface::class),
            get(ShortcodeDefinitionPolicy::class)
        ),
    DiffGenerator::class => create(DiffGenerator::class),
    EnhancedVersionManager::class => create(EnhancedVersionManager::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(DiffGenerator::class),
            get(CodeEditorLogger::class),
            'data/versions',
            50
        ),

    // === Blok: Notifikácie + analytika (Iterácia 6) ===
    GeoIPService::class => create(GeoIPService::class),
    TrackerInterface::class => create(Tracker::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(FileWriterInterface::class),
            get(GeoIPService::class),
            'data/analytics'
        ),
    ReporterInterface::class => create(Reporter::class)
        ->constructor(get(TrackerInterface::class)),
    AnalyticsRetentionService::class => create(AnalyticsRetentionService::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(SettingsRepositoryInterface::class),
            'data/analytics'
        ),
    NotificationService::class => function ($container) {
        return NotificationFactory::create($container->get(SettingsRepositoryInterface::class));
    },
    IncidentNotifier::class => create(IncidentNotifier::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(NotificationService::class),
            get(CacheManager::class)
        ),
    AnalyticsManager::class => create(AnalyticsManager::class)
        ->constructor(
            get(TrackerInterface::class),
            get(ReporterInterface::class),
            get(SettingsRepositoryInterface::class),
            get(CacheManager::class),
            get(IncidentNotifier::class)
        ),
    AnalyticsMiddleware::class => create(AnalyticsMiddleware::class)
        ->constructor(get(AnalyticsManager::class)),
    RealtimeTracker::class => create(RealtimeTracker::class)
        ->constructor(get(TrackerInterface::class)),
    AnalyticsController::class => create(AnalyticsController::class)
        ->constructor(
            get(ReporterInterface::class),
            get(RealtimeTracker::class),
            get(\PaginiumCMS\Core\Security\Firewall\FirewallService::class),
            get(JsonResponder::class)
        ),
    AnalyticsPageviewController::class => create(AnalyticsPageviewController::class)
        ->constructor(get(AnalyticsManager::class), get(JsonResponder::class)),
    AnalyticsPageviewRateLimitMiddleware::class => create(AnalyticsPageviewRateLimitMiddleware::class)
        ->constructor(get(CacheManager::class), ClientIpResolver::trustedProxiesFromEnv()),
    DashboardController::class => create(DashboardController::class)
        ->constructor(
            get(LockManagerInterface::class),
            get(ConflictLoggerInterface::class),
            get(HealthCheckManager::class),
            get(ReporterInterface::class),
            get(RealtimeTracker::class),
            get(ApplicationLogReader::class),
            get(AdminCountsService::class),
            get(ContentStorageStatsService::class),
            get(GettingStartedStatusService::class),
            get(JsonResponder::class)
        ),

    // === Blok: Health checks (Iteration 7) ===
    SystemChecker::class => create(SystemChecker::class),
    DemoStorageQuotaService::class => create(DemoStorageQuotaService::class)
        ->constructor(get(DemoMode::class)),
    StorageChecker::class => create(StorageChecker::class)
        ->constructor(dirname(__DIR__, 3) . '/storage', get(DemoStorageQuotaService::class)),
    CacheChecker::class => create(CacheChecker::class)
        ->constructor(get(CacheManager::class)),
    SecurityChecker::class => create(SecurityChecker::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    QueryIndexChecker::class => create(QueryIndexChecker::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(QueryIndexCapabilityProbe::class)
        ),
    HealthCheckManager::class => create(HealthCheckManager::class)
        ->method('addChecks', [
            get(SystemChecker::class),
            get(StorageChecker::class),
            get(CacheChecker::class),
            get(SecurityChecker::class),
            get(QueryIndexChecker::class),
        ]),
    HealthController::class => create(HealthController::class)
        ->constructor(
            get(HealthCheckManager::class),
            get(JsonResponder::class)
        ),

    NotificationController::class => create(NotificationController::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(NotificationService::class),
            get(ReporterInterface::class),
            get(MonitoringReportScheduler::class),
            get(MonitoringScheduler::class),
            get(SchedulerStateStore::class),
            get(JsonResponder::class)
        ),

    AuditTrailService::class => create(AuditTrailService::class)
        ->constructor(
            get(LoggerInterface::class),
            get(EnhancedVersionManager::class),
            get(UserRepository::class),
            get(IncidentNotifier::class),
            get(AdminOverviewCacheService::class)
        ),
    ContentVersioningService::class => create(ContentVersioningService::class)
        ->constructor(
            get(AuditTrailService::class),
            get(EnhancedVersionManager::class),
            get(ContentRepositoryInterface::class),
            get(FrontMatterParserInterface::class),
            get(ContentCacheService::class)
        ),
    ContentScheduledPublishService::class => create(ContentScheduledPublishService::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(ContentVersioningService::class),
            get(ContentCacheService::class),
            get(\PaginiumCMS\Core\Workflow\Services\OtpWorkflowService::class),
            get(HookEmitter::class)
        ),
    \PaginiumCMS\Core\CodeEditor\Services\CodeEditorAccessPolicy::class => create(\PaginiumCMS\Core\CodeEditor\Services\CodeEditorAccessPolicy::class),
    CodeEditorController::class => create(GatedCodeEditorController::class)
        ->constructor(
            get(CodeEditorManager::class),
            get(DeveloperModeGate::class),
            get(\PaginiumCMS\Core\CodeEditor\Services\CodeEditorAccessPolicy::class),
            get(JsonResponder::class)
        ),
    VersionController::class => create(VersionController::class)
        ->constructor(
            get(EnhancedVersionManager::class),
            get(ContentVersioningService::class),
            get(JsonResponder::class)
        ),
    AuditTrailController::class => create(AuditTrailController::class)
        ->constructor(
            get(AuditTrailService::class),
            get(AdminOverviewCacheService::class),
            get(\PaginiumCMS\Core\Performance\AdminP3AdmissionGuard::class),
            get(JsonResponder::class)
        ),
    DeveloperController::class => create(DeveloperController::class)
        ->constructor(
            get(DeveloperModeGate::class),
            get(DeveloperMode::class),
            get(DeveloperLogger::class),
            get(TwoFactorInterface::class),
            get(UserRepository::class),
            get(AuthenticationInterface::class),
            get(JsonResponder::class)
        ),
    TrashService::class => create(TrashService::class)
        ->constructor(get(FileReaderInterface::class)),
    ContentStorageRetentionService::class => create(ContentStorageRetentionService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(TrashService::class),
            get(EnhancedVersionManager::class),
            get(DraftManagerInterface::class)
        ),
    TrashController::class => create(TrashController::class)
        ->constructor(
            get(TrashService::class),
            get(ContentIndexService::class),
            get(ContentRepositoryInterface::class),
            get(JsonResponder::class)
        ),
    LoginAttemptTracker::class => create(LoginAttemptTracker::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(SettingsRepositoryInterface::class)
        ),
    FirewallScenarioRegistry::class => create(FirewallScenarioRegistry::class),
    FirewallScanner::class => create(FirewallScanner::class)
        ->constructor(get(FirewallScenarioRegistry::class)),
    FirewallBanStore::class => create(FirewallBanStore::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(SettingsRepositoryInterface::class)
        ),
    FirewallIncidentLogger::class => create(FirewallIncidentLogger::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(SettingsRepositoryInterface::class)
        ),
    FirewallService::class => create(FirewallService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(FirewallScanner::class),
            get(FirewallBanStore::class),
            get(FirewallIncidentLogger::class)
        ),
    FirewallController::class => create(FirewallController::class)
        ->constructor(
            get(FirewallService::class),
            get(JsonResponder::class)
        ),
    ApplicationLogReader::class => function (): ApplicationLogReader {
        return new ApplicationLogReader(LogStoragePaths::readerSources());
    },
    ApplicationLogMessageFormatter::class => create(ApplicationLogMessageFormatter::class),
    AccessLogService::class => create(AccessLogService::class)
        ->constructor(
            get(LogWriterInterface::class),
            get(SettingsRepositoryInterface::class)
        ),
    ApplicationLogExportService::class => create(ApplicationLogExportService::class)
        ->constructor(
            get(ApplicationLogReader::class),
            get(ApplicationLogMessageFormatter::class)
        ),
    LogController::class => create(LogController::class)
        ->constructor(
            get(ApplicationLogReader::class),
            get(ApplicationLogMessageFormatter::class),
            get(ApplicationLogExportService::class),
            get(LogRetentionService::class),
            get(\PaginiumCMS\Core\Performance\AdminP3AdmissionGuard::class),
            get(\PaginiumCMS\Core\Logging\Services\AdminExportArtifactStore::class),
            get(\PaginiumCMS\Core\Scheduler\Services\JobQueueStore::class),
            get(\PaginiumCMS\Core\Scheduler\Services\JobWorker::class),
            get(JsonResponder::class)
        ),
    FeedGenerator::class => create(FeedGenerator::class)
        ->constructor(get(QueryIndexInterface::class), get(SettingsRepositoryInterface::class)),
    SitemapGenerator::class => create(SitemapGenerator::class)
        ->constructor(get(QueryIndexInterface::class), get(SettingsRepositoryInterface::class)),
    RobotsTxtGenerator::class => create(RobotsTxtGenerator::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    FeedController::class => create(FeedController::class)
        ->constructor(
            get(FeedGenerator::class),
            get(SitemapGenerator::class),
            get(RobotsTxtGenerator::class),
            get(ContentCacheService::class)
        ),
    SeoMetaBuilder::class => create(SeoMetaBuilder::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    RedirectStore::class => create(RedirectStore::class)
        ->constructor(get(\PaginiumCMS\Core\FlatFile\Contracts\FileReaderInterface::class)),
    NotFoundHitStore::class => create(NotFoundHitStore::class)
        ->constructor(get(\PaginiumCMS\Core\FlatFile\Contracts\FileReaderInterface::class)),
    WebhookRegistryStore::class => create(WebhookRegistryStore::class)
        ->constructor(
            get(\PaginiumCMS\Core\FlatFile\Contracts\FileReaderInterface::class),
            get(\PaginiumCMS\Core\Security\Services\EncryptionService::class)
        ),
    WebhookDeliveryStore::class => create(WebhookDeliveryStore::class)
        ->constructor(get(\PaginiumCMS\Core\FlatFile\Contracts\FileReaderInterface::class)),
    WebhookDeliveryService::class => create(WebhookDeliveryService::class)
        ->constructor(
            get(WebhookRegistryStore::class),
            get(WebhookDeliveryStore::class)
        ),
    OutboundWebhookDispatcher::class => create(OutboundWebhookDispatcher::class)
        ->constructor(
            get(WebhookRegistryStore::class),
            get(WebhookDeliveryStore::class),
            get(\PaginiumCMS\Core\Scheduler\Services\JobRegistryStore::class),
            get(\PaginiumCMS\Core\Scheduler\Services\JobQueueStore::class),
            get(\PaginiumCMS\Core\Scheduler\Services\JobWorker::class)
        ),
    WebhookHookRegistrar::class => create(WebhookHookRegistrar::class)
        ->constructor(
            get(HookManager::class),
            get(OutboundWebhookDispatcher::class)
        ),
    PurgeContentCacheCommand::class => create(PurgeContentCacheCommand::class)
        ->constructor(
            get(ContentCacheService::class),
            get(ContentIndexService::class),
            get(ContentRepositoryInterface::class)
        ),
    WarmAdminOverviewCacheCommand::class => create(WarmAdminOverviewCacheCommand::class)
        ->constructor(get(AdminOverviewCacheWarmer::class)),
    ContentDiagnoseCommand::class => create(ContentDiagnoseCommand::class)
        ->constructor(
            get(FileReaderInterface::class),
            get(ContentRepositoryInterface::class),
            get(ContentIndexService::class),
            get(ContentCacheService::class)
        ),
    ContentMediaReferenceExtractor::class => create(ContentMediaReferenceExtractor::class),
    ContentMediaIntegrityService::class => create(ContentMediaIntegrityService::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(FileReaderInterface::class),
            get(ContentMediaReferenceExtractor::class),
        ),
    ContentVerifyMediaCommand::class => create(ContentVerifyMediaCommand::class)
        ->constructor(get(ContentMediaIntegrityService::class)),
    ContentMediaReferenceRewriter::class => create(ContentMediaReferenceRewriter::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(\PaginiumCMS\Modules\Media\Services\MediaUrlResolver::class),
        ),
    ContentExportService::class => create(ContentExportService::class)
        ->constructor(get(ContentRepositoryInterface::class)),
    WordPressWxrImporter::class => create(WordPressWxrImporter::class),
    MarkdownSiteImportScanner::class => create(MarkdownSiteImportScanner::class)
        ->constructor(get(FrontMatterParserInterface::class)),
    GravPagesImporter::class => create(GravPagesImporter::class)
        ->constructor(get(MarkdownSiteImportScanner::class)),
    JekyllSiteImporter::class => create(JekyllSiteImporter::class)
        ->constructor(get(MarkdownSiteImportScanner::class)),
    HugoSiteImporter::class => create(HugoSiteImporter::class)
        ->constructor(get(MarkdownSiteImportScanner::class)),
    GhostJsonImporter::class => create(GhostJsonImporter::class),
    ContentMigrationArchiveExtractor::class => create(ContentMigrationArchiveExtractor::class)
        ->constructor(get(ZipEntryGuard::class)),
    ContentImportSourceRegistry::class => create(ContentImportSourceRegistry::class)
        ->constructor(
            get(WordPressWxrImporter::class),
            get(GravPagesImporter::class),
            get(JekyllSiteImporter::class),
            get(HugoSiteImporter::class),
            get(GhostJsonImporter::class),
            get(ContentMigrationArchiveExtractor::class)
        ),
    ContentImportService::class => create(ContentImportService::class)
        ->constructor(
            get(ContentRepositoryInterface::class),
            get(ContentImportSourceRegistry::class)
        ),
    ContentMigrationController::class => create(ContentMigrationController::class)
        ->constructor(
            get(ContentImportSourceRegistry::class),
            get(ContentImportService::class),
            get(JsonResponder::class),
            get(UploadPolicyEngine::class)
        ),
    ContentExportCommand::class => create(ContentExportCommand::class)
        ->constructor(get(ContentExportService::class)),
    ContentImportCommand::class => create(ContentImportCommand::class)
        ->constructor(get(ContentImportService::class)),
    ContentLocaleMigrateCommand::class => create(ContentLocaleMigrateCommand::class)
        ->constructor(get(LocalizedContentMigrationService::class)),
    SecurityAuditStore::class => create(SecurityAuditStore::class)
        ->constructor(get(FileReaderInterface::class)),
    AclRepository::class => create(AclRepository::class)
        ->constructor(get(FileReaderInterface::class)),
    PathAclService::class => create(PathAclService::class)
        ->constructor(get(AclRepository::class), get(AuthorizationInterface::class)),
    ContentPathAclGuard::class => create(ContentPathAclGuard::class)
        ->constructor(get(PathAclService::class)),
    OAuthSsoService::class => create(OAuthSsoService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(UserRepository::class),
            get(SessionManager::class)
        ),
    SecurityAuditController::class => create(SecurityAuditController::class)
        ->constructor(get(SecurityAuditStore::class), get(JsonResponder::class)),
    ApiKeyController::class => create(ApiKeyController::class)
        ->constructor(
            get(\PaginiumCMS\Modules\Security\Services\ApiKeyStore::class),
            get(\PaginiumCMS\Modules\Security\Services\ApiKeyVerifier::class),
            get(\PaginiumCMS\Modules\Security\Services\ApiJwtService::class),
            get(SecurityAuditStore::class),
            get(JsonResponder::class)
        ),
    FormController::class => create(FormController::class)
        ->constructor(
            get(FormDefinitionRepository::class),
            get(JsonResponder::class)
        ),
    PublicFormController::class => create(PublicFormController::class)
        ->constructor(
            get(PublicFormService::class),
            get(JsonResponder::class)
        ),
    PublicChatController::class => create(PublicChatController::class)
        ->constructor(
            get(PublicChatService::class),
            get(JsonResponder::class)
        ),
    RedirectController::class => create(RedirectController::class)
        ->constructor(
            get(RedirectStore::class),
            get(JsonResponder::class)
        ),
    NotFoundReportController::class => create(NotFoundReportController::class)
        ->constructor(
            get(NotFoundHitStore::class),
            get(JsonResponder::class)
        ),
    WebhookController::class => create(WebhookController::class)
        ->constructor(
            get(WebhookRegistryStore::class),
            get(WebhookDeliveryStore::class),
            get(OutboundWebhookDispatcher::class),
            get(JsonResponder::class)
        ),
    GdprExportService::class => create(GdprExportService::class)
        ->constructor(
            get(\PaginiumCMS\Modules\Comments\Services\CommentsRepository::class),
            get(\PaginiumCMS\Modules\Messages\Services\MessageRepository::class),
            get(\PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class)
        ),
    GdprAnonymizeService::class => create(GdprAnonymizeService::class)
        ->constructor(
            get(UserRepository::class),
            get(UserAvatarService::class),
            get(\PaginiumCMS\Modules\Comments\Services\CommentsRepository::class),
            get(\PaginiumCMS\Modules\Messages\Services\MessageRepository::class),
            get(\PaginiumCMS\Modules\Newsletter\Contracts\NewsletterRepositoryInterface::class),
            get(MailboxSecretRepository::class),
            get(MailClientStateRepository::class)
        ),
    GdprController::class => create(GdprController::class)
        ->constructor(
            get(UserRepository::class),
            get(GdprExportService::class),
            get(GdprAnonymizeService::class),
            get(SecurityAuditStore::class),
            get(JsonResponder::class)
        ),
    HeadlessTokenController::class => create(HeadlessTokenController::class)
        ->constructor(
            get(\PaginiumCMS\Modules\Security\Services\ApiJwtService::class),
            get(SecurityAuditStore::class),
            get(JsonResponder::class)
        ),
    AclController::class => create(AclController::class)
        ->constructor(get(AclRepository::class), get(SecurityLogger::class), get(JsonResponder::class)),
    SsoController::class => create(SsoController::class)
        ->constructor(
            get(OAuthSsoService::class),
            get(SettingsRepositoryInterface::class),
            get(SecurityLogger::class),
            get(JsonResponder::class)
        ),
    BlueprintRepository::class => create(BlueprintRepository::class)
        ->constructor(get(FileReaderInterface::class)),
    DynamicValidator::class => create(DynamicValidator::class)
        ->constructor(get(BlueprintRepository::class), get(Validator::class)),
    BlueprintController::class => create(BlueprintController::class)
        ->constructor(
            get(BlueprintRepository::class),
            get(DynamicValidator::class),
            get(JsonResponder::class)
        ),
    DemoMode::class => create(DemoMode::class),
    DemoLoginGuard::class => create(DemoLoginGuard::class)
        ->constructor(get(DemoMode::class)),
    DemoStorageService::class => create(DemoStorageService::class)
        ->constructor(get(DemoMode::class), get(FileReaderInterface::class)),
    DemoDataProviderInterface::class => create(DemoDataProvider::class)
        ->constructor(get(DemoMode::class)),
    DemoController::class => create(DemoController::class)
        ->constructor(
            get(DemoStorageService::class),
            get(AuthenticationInterface::class),
            get(LoginAttemptTracker::class),
            get(SecurityLogger::class),
            get(JsonResponder::class)
        ),
    DemoResetScheduler::class => create(DemoResetScheduler::class)
        ->constructor(get(DemoMode::class), get(DemoStorageService::class)),
    RunDemoResetCommand::class => create(RunDemoResetCommand::class)
        ->constructor(get(DemoResetScheduler::class)),
    OriginPanelMode::class => create(OriginPanelMode::class),
    ProbeSupport::class => create(ProbeSupport::class),
    FeatureProbeRegistry::class => create(FeatureProbeRegistry::class)
        ->constructor(
            get(ProbeSupport::class),
            get(\PaginiumCMS\Core\Security\Services\EncryptionService::class),
        ),
    ProjectCatalogReader::class => create(ProjectCatalogReader::class),
    CatalogDeployStatusResolver::class => create(CatalogDeployStatusResolver::class),
    ImplementationChecklistReader::class => create(ImplementationChecklistReader::class),
    OriginCatalogLabelResolver::class => create(OriginCatalogLabelResolver::class)
        ->constructor(get(SettingsRepositoryInterface::class)),
    ProjectCatalogMergeService::class => create(ProjectCatalogMergeService::class)
        ->constructor(
            get(ProjectCatalogReader::class),
            get(CatalogDeployStatusResolver::class),
            get(ImplementationChecklistReader::class),
            get(OriginCatalogLabelResolver::class),
        ),
    SetupAccessGuard::class => create(SetupAccessGuard::class),
    SetupStatusService::class => create(SetupStatusService::class)
        ->constructor(
            get(SettingsRepositoryInterface::class),
            get(UserRepository::class),
        ),
    SetupPreflightService::class => create(SetupPreflightService::class)
        ->constructor(
            __DIR__ . '/../../../storage',
            null,
            get(\PaginiumCMS\Core\Security\Services\EncryptionService::class),
        ),
    FirstAdminBootstrapService::class => create(FirstAdminBootstrapService::class)
        ->constructor(
            get(UserRepository::class),
            get(PasswordPolicyInterface::class),
        ),
    SetupController::class => create(SetupController::class)
        ->constructor(
            get(SetupStatusService::class),
            get(SetupAccessGuard::class),
            get(SetupPreflightService::class),
            get(FirstAdminBootstrapService::class),
            get(SettingsRepositoryInterface::class),
            get(Validator::class),
            get(JsonResponder::class),
        ),
    OriginController::class => create(OriginController::class)
        ->constructor(
            get(FeatureProbeRegistry::class),
            get(ProjectCatalogMergeService::class),
            get(OriginCatalogLabelResolver::class),
            get(HealthCheckManager::class),
            get(AdminCountsService::class),
            get(JsonResponder::class)
        ),
];
