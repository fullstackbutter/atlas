<?php

namespace Butter\Atlas;

use Illuminate\Http\Client\Response;

final readonly class RenderedPdf
{
    public function __construct(
        public string $bytes,
        public ?string $engine = null,
        public ?string $engineVersion = null,
        /** USD charged, as a string such as "0.005". */
        public ?string $cost = null,
        /** USD left on the account after the charge; null on keyless calls. */
        public ?string $balance = null,
        public ?string $requestId = null,
        /** True when an Idempotency-Key replayed a stored response; nothing ran or was charged again. */
        public bool $replayed = false,
    ) {}

    public static function fromResponse(Response $response): self
    {
        $header = fn (string $name): ?string => $response->header($name) === '' ? null : $response->header($name);

        return new self(
            bytes: $response->body(),
            engine: $header('Pdf-Engine'),
            engineVersion: $header('Pdf-Engine-Version'),
            cost: $header('Cost-USD'),
            balance: $header('Balance-USD'),
            requestId: $header('Request-Id'),
            replayed: $header('Idempotent-Replayed') === 'true',
        );
    }
}
