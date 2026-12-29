<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;

/**
 * Thrown when a request is valid but the current state of the record does not allow it.
 * Renders itself as the JSON the admin pages expect.
 */
class ActionNotAllowedException extends \Exception
{
    public function __construct(private array $payload, private int $status)
    {
        parent::__construct($payload['error'] ?? $payload['message'] ?? 'Action not allowed.');
    }

    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json($this->payload, $this->status);
    }
}
