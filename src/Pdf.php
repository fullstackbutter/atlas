<?php

namespace Butter\Atlas;

use Butter\Atlas\Exceptions\AtlasException;

/**
 * API Butter's PDF printer: POST /v1/pdf and POST /v1/pdf/validate.
 *
 * Documents follow the teylabs.pdf/v1 schema (https://api.butter.pub/schemas/teylabs.pdf.v1.json)
 * and are sent as they are, not wrapped in a document property.
 */
final class Pdf
{
    public function __construct(private readonly Connection $connection) {}

    /**
     * Render a teylabs.pdf/v1 document. Metered: test keys are free and watermarked.
     *
     * @param  array<string, mixed>  $document
     *
     * @throws AtlasException
     */
    public function render(array $document, ?string $idempotencyKey = null): RenderedPdf
    {
        $request = $this->connection->request()->accept('application/pdf');

        if ($idempotencyKey !== null) {
            $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        return RenderedPdf::fromResponse($this->connection->successful($request->post('pdf', $document)));
    }

    /** @throws AtlasException */
    public function html(string $html, ?string $idempotencyKey = null): RenderedPdf
    {
        return $this->render(['html' => $html], $idempotencyKey);
    }

    /** @throws AtlasException */
    public function markdown(string $markdown, ?string $idempotencyKey = null): RenderedPdf
    {
        return $this->render(['markdown' => $markdown], $idempotencyKey);
    }

    /**
     * Check a document, {html} or {markdown} input without rendering or charging. Needs no key.
     *
     * @param  array<string, mixed>  $input
     * @return Problem|null null when the input is valid, otherwise the 422 problem with field-pointed errors
     *
     * @throws AtlasException for anything other than valid or invalid, such as 429 too_many_requests
     */
    public function validate(array $input): ?Problem
    {
        $response = $this->connection->request()->post('pdf/validate', $input);

        if ($response->status() === 422) {
            return Problem::fromResponse($response);
        }

        $this->connection->successful($response);

        return null;
    }
}
