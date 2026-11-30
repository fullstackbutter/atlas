<?php

use Butter\Atlas\Exceptions\AtlasException;
use Butter\Atlas\Pdf;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

$document = [
    'schema' => 'teylabs.pdf/v1',
    'blocks' => [
        ['type' => 'heading', 'level' => 1, 'text' => 'Quarterly summary'],
        ['type' => 'table', 'rows' => [['Item', 'Count'], ['Widgets', '12']]],
    ],
];

it('posts the document unwrapped with the key and reads the PDF and its headers', function () use ($document) {
    Http::fake(['api.butter.pub/v1/pdf' => Http::response('%PDF-1.7 bytes', 200, [
        'Content-Type' => 'application/pdf',
        'Pdf-Engine' => 'mpdf',
        'Pdf-Engine-Version' => '8.2.6',
        'Cost-USD' => '0.005',
        'Balance-USD' => '4.995',
        'Request-Id' => 'req_01jbz8c6m3x4v9t2q7w5n8r0ka',
        'Idempotent-Replayed' => 'true',
    ])]);

    $pdf = app(Pdf::class)->render($document, idempotencyKey: 'invoice-42');

    expect($pdf->bytes)->toBe('%PDF-1.7 bytes')
        ->and($pdf->engine)->toBe('mpdf')
        ->and($pdf->engineVersion)->toBe('8.2.6')
        ->and($pdf->cost)->toBe('0.005')
        ->and($pdf->balance)->toBe('4.995')
        ->and($pdf->requestId)->toBe('req_01jbz8c6m3x4v9t2q7w5n8r0ka')
        ->and($pdf->replayed)->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://api.butter.pub/v1/pdf'
        && $request->data() === $document
        && $request->hasHeader('Authorization', 'Bearer abk_test_'.str_repeat('a', 64))
        && $request->hasHeader('Idempotency-Key', 'invoice-42')
        && $request->hasHeader('Accept', 'application/pdf'));
});

it('leaves optional headers null and sends no Idempotency-Key unless asked', function () {
    Http::fake(['api.butter.pub/v1/pdf' => Http::response('%PDF', 200)]);

    $pdf = app(Pdf::class)->html('<h1>Hi</h1>');

    expect($pdf->balance)->toBeNull()->and($pdf->replayed)->toBeFalse();
    Http::assertSent(fn (Request $request) => $request->data() === ['html' => '<h1>Hi</h1>'] && ! $request->hasHeader('Idempotency-Key'));
});

it('wraps markdown in the markdown input', function () {
    Http::fake(['api.butter.pub/v1/pdf' => Http::response('%PDF', 200)]);

    app(Pdf::class)->markdown('# Hello');

    Http::assertSent(fn (Request $request) => $request->data() === ['markdown' => '# Hello']);
});

it('throws the problem when the balance is short, keeping its extra members', function () use ($document) {
    Http::fake(['api.butter.pub/v1/pdf' => Http::response(problem(402, 'insufficient_balance', 'This call costs $0.005 and the balance is $0.001.', [
        'cost' => '0.005', 'balance' => '0.001', 'top_up_url' => 'https://apibutter.com/billing',
    ]), 402, ['Content-Type' => 'application/problem+json'])]);

    try {
        app(Pdf::class)->render($document);
        $this->fail('Expected an AtlasException.');
    } catch (AtlasException $e) {
        expect($e->problem->status)->toBe(402)
            ->and($e->problem->code)->toBe('insufficient_balance')
            ->and($e->problem->body['top_up_url'])->toBe('https://apibutter.com/billing')
            ->and($e->getCode())->toBe(402)
            ->and($e->getMessage())->toBe('API Butter 402 insufficient_balance: This call costs $0.005 and the balance is $0.001.')
            ->and($e->getMessage())->not->toContain('abk_');
    }
});

it('returns null for a valid input', function () use ($document) {
    Http::fake(['api.butter.pub/v1/pdf/validate' => Http::response(['valid' => true])]);

    expect(app(Pdf::class)->validate($document))->toBeNull();
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.butter.pub/v1/pdf/validate');
});

it('returns the field-pointed problem for an invalid input instead of throwing', function () {
    Http::fake(['api.butter.pub/v1/pdf/validate' => Http::response(problem(422, 'invalid_document', 'The document is invalid.', [
        'param' => 'blocks.0.level',
        'errors' => ['blocks.0.level' => ['The level must be between 1 and 6.']],
    ]), 422)]);

    $problem = app(Pdf::class)->validate(['schema' => 'teylabs.pdf/v1', 'blocks' => [['type' => 'heading', 'level' => 9, 'text' => 'x']]]);

    expect($problem?->code)->toBe('invalid_document')
        ->and($problem?->param)->toBe('blocks.0.level')
        ->and($problem?->errors)->toBe(['blocks.0.level' => ['The level must be between 1 and 6.']]);
});

it('throws when validation is rate limited', function () use ($document) {
    Http::fake(['api.butter.pub/v1/pdf/validate' => Http::response(problem(429, 'too_many_requests', 'Slow down.'), 429, ['Retry-After' => '12'])]);

    expect(fn () => app(Pdf::class)->validate($document))
        ->toThrow(AtlasException::class, 'API Butter 429 too_many_requests: Slow down.');
});
