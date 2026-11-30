<?php

namespace Butter\Atlas;

use Illuminate\Http\Client\Response;

/**
 * One page of a list. Pass nextCursor back unchanged as cursor, with the same filters, for the next one.
 */
final readonly class Page
{
    /** @param list<array<string, mixed>> $data */
    public function __construct(
        public array $data,
        public bool $hasMore,
        public ?string $nextCursor,
    ) {}

    public static function fromResponse(Response $response): self
    {
        /** @var list<array<string, mixed>> $data */
        $data = $response->json('data', []);
        $cursor = $response->json('next_cursor');

        return new self(
            data: $data,
            hasMore: $response->json('has_more') === true,
            nextCursor: is_string($cursor) ? $cursor : null,
        );
    }
}
