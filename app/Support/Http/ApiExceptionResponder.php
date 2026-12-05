<?php

namespace App\Support\Http;

use App\Enums\ErrorCode;
use App\Exceptions\DomainException;
use App\Http\Concerns\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ApiExceptionResponder
{
    use ApiResponse;

    /**
     * Render API exceptions using the unified Api-spec.md error contract.
     */
    public function render(Throwable $exception): ?JsonResponse
    {
        if ($exception instanceof DomainException) {
            return $this->errorResponse(
                errorCode: $exception->errorCode,
                message: $exception->getMessage(),
                status: $exception->httpStatus(),
                fields: $exception->fields,
                headers: $exception->headers,
            );
        }

        if ($exception instanceof ValidationException) {
            /** @var array<string, list<string>> $fields */
            $fields = $exception->errors();

            return $this->errorResponse(
                errorCode: ErrorCode::ValidationError,
                message: ErrorCode::ValidationError->defaultMessage(),
                status: 422,
                fields: $fields,
            );
        }

        if ($exception instanceof AuthenticationException) {
            return $this->errorResponse(ErrorCode::Unauthenticated);
        }

        if ($exception instanceof AuthorizationException || $exception instanceof AccessDeniedHttpException) {
            return $this->errorResponse(ErrorCode::Forbidden);
        }

        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return $this->errorResponse(ErrorCode::NotFound);
        }

        if ($exception instanceof ThrottleRequestsException) {
            $headers = [];
            $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;

            if ($retryAfter !== null) {
                $headers['Retry-After'] = (string) $retryAfter;
            }

            return $this->errorResponse(
                errorCode: ErrorCode::RateLimited,
                headers: $headers,
            );
        }

        return null;
    }
}
