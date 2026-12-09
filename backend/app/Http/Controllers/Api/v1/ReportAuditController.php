<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportAuditController extends Controller
{
    use ApiResponses;

    private const AUDIT_VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'sekretariat'];

    public function __construct(
        protected ReportExportService $reportExportService
    ) {}

    /**
     * GET /api/v1/audit-logs (UAT 13)
     */
    public function indexAuditLogs(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::AUDIT_VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = AuditLog::query()->orderByDesc('created_at')->orderByDesc('id');

        if ($request->filled('action')) {
            $query->where('action', $request->query('action'));
        }

        if ($request->filled('auditable_type')) {
            $query->where('auditable_type', $request->query('auditable_type'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar jejak audit berhasil dimuat.');
    }

    /**
     * GET /api/v1/audit-logs/{auditLog}
     */
    public function showAuditLog(Request $request, AuditLog $auditLog): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::AUDIT_VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail jejak audit berhasil dimuat.', $auditLog);
    }

    /**
     * GET /api/v1/exports/{type} (UAT 12 — Ekspor CSV terotorisasi dengan definisi sama seperti dashboard)
     */
    public function exportCsv(Request $request, string $type): StreamedResponse|JsonResponse
    {
        try {
            $allowedRoles = $this->reportExportService->allowedRolesFor($type);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }

        if (! $this->hasAllowedRole($request, $allowedRoles)) {
            return $this->forbiddenResponse('Anda tidak memiliki izin untuk mengekspor laporan tipe ini.');
        }

        $festivalId = $request->filled('festival_id') ? (int) $request->query('festival_id') : null;

        return $this->reportExportService->streamCsv($type, $festivalId);
    }
}
