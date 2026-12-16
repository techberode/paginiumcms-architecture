<?php

declare(strict_types=1);

use PaginiumCMS\Http\Controllers\Public\PublicChatController;
use PaginiumCMS\Http\Support\RouteBootstrap;
use Slim\App;

return function (App $app): void {
    $container = RouteBootstrap::container($app);
    $controller = $container->get(PublicChatController::class);

    $app->get('/api/public/ai-chat/config', [$controller, 'config']);
    $app->post('/api/public/ai-chat/message', [$controller, 'message']);
    $app->post('/api/public/ai-chat/handoff', [$controller, 'handoff']);
};
