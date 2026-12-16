<?php

declare(strict_types=1);

namespace PaginiumCMS\Http\Controllers\Public;

use PaginiumCMS\Core\Agent\Exception\PublicChatException;
use PaginiumCMS\Core\Agent\Services\PublicChatService;
use PaginiumCMS\Http\Support\JsonResponder;
use PaginiumCMS\Http\Support\RequestJsonBody;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PublicChatController
{
    public function __construct(
        private PublicChatService $chat,
        private JsonResponder $json,
    ) {
    }

    public function config(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->json->success($response, $this->chat->publicConfig());
    }

    public function message(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = RequestJsonBody::decode($request);
        if (!is_array($data)) {
            return $this->json->error($response, 'Invalid payload', 400);
        }

        try {
            return $this->json->success($response, $this->chat->reply(
                (string) ($data['message'] ?? ''),
                (string) ($data['sessionId'] ?? ''),
                (string) ($data['_hp'] ?? ''),
                $this->ip($request),
            ));
        } catch (PublicChatException $e) {
            return $this->json->error($response, $e->getMessage(), $e->httpStatus);
        }
    }

    public function handoff(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = RequestJsonBody::decode($request);
        if (!is_array($data)) {
            return $this->json->error($response, 'Invalid payload', 400);
        }

        try {
            return $this->json->success($response, $this->chat->handoff(
                (string) ($data['message'] ?? ''),
                (string) ($data['sessionId'] ?? ''),
                (string) ($data['email'] ?? ''),
                (string) ($data['name'] ?? ''),
                (string) ($data['_hp'] ?? ''),
                $this->ip($request),
            ), 201);
        } catch (PublicChatException $e) {
            return $this->json->error($response, $e->getMessage(), $e->httpStatus);
        }
    }

    private function ip(ServerRequestInterface $request): string
    {
        return (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
    }
}
