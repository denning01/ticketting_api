<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Generic, reusable response envelope used by every mutating endpoint so
 * that API consumers always receive a predictable top-level shape:
 *
 * {
 *   "success": true,
 *   "message": "...",
 *   "data": { ... }
 * }
 */
class ResponseEnvelope extends JsonResource
{
    public function __construct(
        protected mixed $payload,
        protected string $message,
        protected bool $success = true,
    ) {
        parent::__construct($payload);
    }

    public static function envelope(
    mixed $payload = null,
    string $message = '',
    bool $success = true
): self {
    return new self($payload, $message, $success);
}

    public function toArray(Request $request): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->payload instanceof JsonResource || $this->payload instanceof \Illuminate\Http\Resources\Json\ResourceCollection
                ? $this->payload
                : $this->payload,
        ];
    }
}
