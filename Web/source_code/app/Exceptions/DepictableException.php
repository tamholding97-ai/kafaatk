<?php

namespace App\Exceptions;

use Exception;

class DepictableException extends Exception
{
    public function report()
    {
        return false;
    }

    public function render($request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $this->getMessage(),
            ], $this->getCode() ?: 400);
        }

        return back()->with('error', $this->getMessage());
    }
}
