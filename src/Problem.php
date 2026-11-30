<?php

namespace Butter\Atlas;

use Illuminate\Http\Client\Response;

/**
 * An API Butter error: RFC 9457 Problem Details. Branch on code; show detail to people.
 * Error-specific members (cost, balance, top_up_url, support_url, part, reason, …) stay in body.
 */
final readonly class Problem
{
    /**
     * @param  array<string, list<string>>|null  $errors  field pointer => messages, on 422
     * @param  array<string, mixed>  $body  the whole decoded body
     */
    public function __construct(
        public int $status,
        public string $code,
        public string $title,
        public string $detail,
        public ?string $param = null,
        public ?array $errors = null,
        public ?string $requestId = null,
        public array $body = [],
    ) {}

    public static function fromResponse(Response $response): self
    {
        $body = $response->json();

        if (! is_array($body)) {
            // Not Problem Details, e.g. an HTML error page from a proxy in front of the API.
            $reason = $response->reason() !== '' ? $response->reason() : 'HTTP error';

            return new self($response->status(), 'http_error', $reason, $reason, requestId: self::string($response->header('Request-Id')));
        }

        /** @var array<string, mixed> $body */
        /** @var array<string, list<string>>|null $errors */
        $errors = is_array($body['errors'] ?? null) ? $body['errors'] : null;

        return new self(
            status: is_int($body['status'] ?? null) ? $body['status'] : $response->status(),
            code: self::string($body['code'] ?? null) ?? 'http_error',
            title: self::string($body['title'] ?? null) ?? $response->reason(),
            detail: self::string($body['detail'] ?? null) ?? $response->reason(),
            param: self::string($body['param'] ?? null),
            errors: $errors,
            requestId: self::string($body['request_id'] ?? null) ?? self::string($response->header('Request-Id')),
            body: $body,
        );
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
