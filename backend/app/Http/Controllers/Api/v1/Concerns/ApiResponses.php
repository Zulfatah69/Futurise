<?php

namespace App\Http\Controllers\Api\v1\Concerns;

use App\Exceptions\DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait ApiResponses
{
    protected function jsonResponse(
        bool $success,
        string $message,
        mixed $data = null,
        mixed $meta = null,
        int $code = 200
    ): JsonResponse {
        return response()->json([
            'success' => $success,
            'message' => $message,
            'data'    => $data,
            'meta'    => $meta,
        ], $code);
    }

    protected function paginatedResponse(LengthAwarePaginator $paginator, string $message): JsonResponse
    {
        return $this->jsonResponse(true, $message, $paginator->items(), [
            'current_page' => $paginator->currentPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'last_page'    => $paginator->lastPage(),
        ]);
    }

    /**
     * @param  array<int, string>  $roles
     */
    protected function hasAllowedRole(Request $request, array $roles): bool
    {
        $user = $request->user();

        return $user !== null
            && $user->account_status === 'active'
            && $user->hasAnyRole($roles);
    }

    protected function forbiddenResponse(string $message = 'Akses ditolak. Anda tidak memiliki kewenangan untuk aksi ini.'): JsonResponse
    {
        return $this->jsonResponse(false, $message, null, null, 403);
    }

    protected function domainErrorResponse(DomainException $e): JsonResponse
    {
        return $this->jsonResponse(false, $e->getMessage(), $e->data, null, $e->statusCode);
    }
}
