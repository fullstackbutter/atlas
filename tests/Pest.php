<?php

use Butter\Atlas\Tests\TestCase;

pest()->extend(TestCase::class)->in(__DIR__);

/**
 * A Problem Details body shaped like API Butter's, from its OpenAPI examples.
 *
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function problem(int $status, string $code, string $detail, array $extra = []): array
{
    return [
        'type' => "https://apibutter.com/docs/errors/{$code}",
        'title' => 'Error',
        'status' => $status,
        'detail' => $detail,
        'code' => $code,
        'param' => null,
        'errors' => null,
        'request_id' => 'req_01jbz8c6m3x4v9t2q7w5n8r0ka',
        ...$extra,
    ];
}
