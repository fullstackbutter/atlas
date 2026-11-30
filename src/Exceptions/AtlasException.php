<?php

namespace Butter\Atlas\Exceptions;

use Butter\Atlas\Problem;
use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * API Butter answered with an error status. Network failures stay Laravel's ConnectionException.
 */
final class AtlasException extends RuntimeException
{
    public function __construct(public readonly Problem $problem, public readonly Response $response)
    {
        parent::__construct("API Butter {$problem->status} {$problem->code}: {$problem->detail}", $problem->status);
    }

    public static function fromResponse(Response $response): self
    {
        return new self(Problem::fromResponse($response), $response);
    }
}
