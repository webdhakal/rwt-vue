<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class CustomValidationException extends Exception
{
    protected array $errors;
    protected int $status;

    public function __construct(
        array $errors,
        ?string $message = null,
        int $status = 422
    ) {
        $this->errors = $errors;
        $this->status = $status;

        // Get first error message safely
        $firstMessage = collect($errors)->flatten()->first()
            ?? 'The given data was invalid.';

        parent::__construct(
            $message ?? $firstMessage,
            $status
        );
    }

    /**
     * Get validation errors
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Render the exception into an HTTP response.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        // API / JSON response
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'errors'  => $this->errors,
            ], $this->status);
        }

        // Web response (Blade / Inertia)
        return redirect()
            ->back()
            ->withErrors($this->errors)
            ->withInput();
    }
}
