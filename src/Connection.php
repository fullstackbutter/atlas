<?php

namespace Butter\Atlas;

use Butter\Atlas\Exceptions\AtlasException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * One API Butter account: its key, host and timeout. Build another one to call with a different key.
 */
final class Connection
{
    public function __construct(
        private readonly Factory $http,
        private readonly ?string $key,
        private readonly string $url = 'https://api.butter.pub',
        private readonly int $timeout = 30,
    ) {}

    /** A fresh request against /v1, with the key as a Bearer token when there is one. */
    public function request(): PendingRequest
    {
        $request = $this->http
            ->baseUrl(rtrim($this->url, '/').'/v1')
            ->timeout($this->timeout)
            ->acceptJson();

        return $this->key === null || $this->key === '' ? $request : $request->withToken($this->key);
    }

    /** @throws AtlasException when the response is not 2xx */
    public function successful(Response $response): Response
    {
        if (! $response->successful()) {
            throw AtlasException::fromResponse($response);
        }

        return $response;
    }
}
