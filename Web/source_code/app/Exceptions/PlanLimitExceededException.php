<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A tenant tried to create something its plan does not allow.
 *
 * Renders itself as 402 Payment Required - the same status the suspension
 * middleware uses - so a client can distinguish "upgrade to continue" from a
 * permission failure (403) or a validation failure (422).
 */
class PlanLimitExceededException extends Exception
{
    public function __construct(
        public readonly string $resource,
        public readonly int $used,
        public readonly int $limit,
        public readonly string $planName,
        ?string $message = null,
    ) {
        parent::__construct(
            $message ?? "Your {$planName} plan allows {$limit} {$resource}; you are using {$used}."
        );
    }

    public function render(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $payload = [
            'message' => $this->getMessage(),
            'error' => 'plan_limit_exceeded',
            'resource' => $this->resource,
            'used' => $this->used,
            'limit' => $this->limit,
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json($payload, 402);
        }

        return back()->with('error', $this->getMessage());
    }
}
