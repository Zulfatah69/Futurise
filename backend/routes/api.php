<?php

use App\Http\Controllers\Api\v1\AssessmentController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\BoothController;
use App\Http\Controllers\Api\v1\CommitteeController;
use App\Http\Controllers\Api\v1\CommitteeTaskController;
use App\Http\Controllers\Api\v1\DivisionController;
use App\Http\Controllers\Api\v1\FestivalController;
use App\Http\Controllers\Api\v1\FinanceController;
use App\Http\Controllers\Api\v1\InstitutionController;
use App\Http\Controllers\Api\v1\JuriController;
use App\Http\Controllers\Api\v1\KriteriaPenilaianController;
use App\Http\Controllers\Api\v1\LocationScheduleController;
use App\Http\Controllers\Api\v1\ParticipantController;
use App\Http\Controllers\Api\v1\PublicationController;
use App\Http\Controllers\Api\v1\ReportAuditController;
use App\Http\Controllers\Api\v1\SponsorPartnerController;
use App\Http\Controllers\Api\v1\VisitorController;
use App\Http\Controllers\Api\v1\WorkController;
use App\Http\Controllers\Api\v1\WorkPartnershipController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // ── Autentikasi Publik (Tahap 1: Registrasi Akun + Rate Limiting) ────────
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp']);
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    });

    // ── Referensi Data Institusi (Autocomplete Pencarian PT & SMK) ───────────
    Route::get('/institusi/search', [InstitutionController::class, 'search']);

    // ── Etalase Galeri Karya Publik (Showcase & Expo) ─────────────────────────
    Route::get('/showcase', [PublicationController::class, 'publicShowcase']);
    Route::get('/showcase/{slug}', [PublicationController::class, 'publicShowcaseDetail']);
    Route::post('/showcase/{slug}/like', [PublicationController::class, 'like'])->middleware('throttle:30,1');

    // ── Festival Publik ───────────────────────────────────────────────────────
    Route::get('/festivals', [FestivalController::class, 'index']);
    Route::get('/festivals/active', [FestivalController::class, 'active']);
    Route::get('/festivals/{idOrSlug}', [FestivalController::class, 'show']);
    Route::get('/festivals/{id}/periods', [FestivalController::class, 'getPeriods']);
    Route::get('/festivals/{id}/categories', [FestivalController::class, 'getCategories']);

    // ── Lokasi, Jadwal, Sponsor, Mitra, Registrasi & Interaksi Publik (Dev 2) ─
    Route::get('/public/locations', [LocationScheduleController::class, 'publicLocations']);
    Route::get('/public/schedules', [LocationScheduleController::class, 'publicSchedules']);
    Route::get('/public/sponsors', [SponsorPartnerController::class, 'publicSponsors']);
    Route::get('/public/partners', [SponsorPartnerController::class, 'publicPartners']);
    Route::get('/public/work-partnerships', [WorkPartnershipController::class, 'publicIndex']);
    Route::post('/visitor-registrations', [VisitorController::class, 'register'])->middleware('throttle:20,1');
    Route::get('/works/{karya}/interactions', [VisitorController::class, 'indexWorkInteractions']);
    Route::post('/works/{karya}/interactions', [VisitorController::class, 'storeWorkInteraction'])->middleware('throttle:30,1');

    // ── Protected Routes (Sanctum Bearer Token) ──────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Tahap 2: Registrasi & Profil Peserta Lomba setelah login
        Route::post('/participants/register', [AuthController::class, 'registerParticipant']);
        Route::get('/participants', [ParticipantController::class, 'index']);
        Route::get('/participants/{id}', [ParticipantController::class, 'show']);
        Route::match(['put', 'patch'], '/participants/{id}', [ParticipantController::class, 'update']);
        Route::delete('/participants/{id}', [ParticipantController::class, 'destroy']);

        // ── Festival Management (Admin/Panitia) ───────────────────────────────
        Route::post('/festivals', [FestivalController::class, 'store']);
        Route::match(['put', 'patch'], '/festivals/{id}', [FestivalController::class, 'update']);
        Route::delete('/festivals/{id}', [FestivalController::class, 'destroy']);

        Route::post('/festivals/{id}/periods', [FestivalController::class, 'storePeriod']);
        Route::match(['put', 'patch'], '/festivals/{id}/periods/{periodId}', [FestivalController::class, 'updatePeriod']);
        Route::delete('/festivals/{id}/periods/{periodId}', [FestivalController::class, 'destroyPeriod']);

        Route::post('/festivals/{id}/categories', [FestivalController::class, 'storeCategory']);
        Route::match(['put', 'patch'], '/festivals/{id}/categories/{categoryId}', [FestivalController::class, 'updateCategory']);
        Route::delete('/festivals/{id}/categories/{categoryId}', [FestivalController::class, 'destroyCategory']);

        // ── Pengajuan Karya Lomba & Berkas ─────────────────────────────────────
        Route::get('/works', [WorkController::class, 'index']);
        Route::post('/works', [WorkController::class, 'store']);
        Route::get('/works/{id}', [WorkController::class, 'show']);
        Route::put('/works/{id}', [WorkController::class, 'update']);
        Route::patch('/works/{id}', [WorkController::class, 'update']);
        Route::delete('/works/{id}', [WorkController::class, 'destroy']);
        Route::post('/works/{id}/submit', [WorkController::class, 'submit']);
        Route::post('/works/{id}/review', [WorkController::class, 'review']);
        Route::post('/works/{id}/files', [WorkController::class, 'uploadFile']);
        Route::get('/works/{id}/files', [WorkController::class, 'getFiles']);
        Route::delete('/works/{id}/files/{fileId}', [WorkController::class, 'deleteFile']);
        Route::get('/works/{id}/team-members', [WorkController::class, 'getTeamMembers']);
        Route::post('/works/{id}/team-members', [WorkController::class, 'addTeamMember']);
        Route::delete('/works/{id}/team-members/{memberId}', [WorkController::class, 'removeTeamMember']);

        // ── Manajemen Publikasi Karya (Kurasi & Showcase) ─────────────────────
        Route::get('/work-publications', [PublicationController::class, 'index']);
        Route::post('/work-publications', [PublicationController::class, 'store']);
        Route::get('/work-publications/{id}', [PublicationController::class, 'show']);
        Route::match(['put', 'patch'], '/work-publications/{id}', [PublicationController::class, 'update']);
        Route::post('/work-publications/{id}/submit', [PublicationController::class, 'submitForApproval']);
        Route::post('/work-publications/{id}/approve', [PublicationController::class, 'approve']);
        Route::post('/work-publications/{id}/publish', [PublicationController::class, 'publish']);
        Route::post('/work-publications/{id}/withdraw', [PublicationController::class, 'withdraw']);
        Route::get('/work-publications/{id}/logs', [PublicationController::class, 'logs']);

        // ── Kepanitiaan, Divisi & Shift Penugasan ─────────────────────────────
        Route::get('/committee', [CommitteeController::class, 'index']);
        Route::post('/committee', [CommitteeController::class, 'store']);
        Route::get('/committee/{committee}', [CommitteeController::class, 'show']);
        Route::match(['put', 'patch'], '/committee/{committee}', [CommitteeController::class, 'update']);
        Route::delete('/committee/{committee}', [CommitteeController::class, 'destroy']);
        Route::get('/festivals/{festival}/committee', [CommitteeController::class, 'festivalCommittee']);
        Route::post('/festivals/{festival}/committee/{committee}/assign', [CommitteeController::class, 'assignToFestival']);
        Route::match(['put', 'patch'], '/committee-assignments/{assignment}', [CommitteeController::class, 'updateAssignment']);

        // Peran & Hak Akses Kepanitiaan
        Route::get('/access-roles', [CommitteeController::class, 'accessRoles']);
        Route::post('/access-roles', [CommitteeController::class, 'storeAccessRole']);
        Route::match(['put', 'patch'], '/access-roles/{role}', [CommitteeController::class, 'updateAccessRole']);
        Route::post('/committee/{committee}/roles', [CommitteeController::class, 'assignRole']);
        Route::delete('/committee/{committee}/roles/{role}', [CommitteeController::class, 'revokeRole']);

        // Divisi Panitia Festival
        Route::get('/festivals/{festival}/divisions', [DivisionController::class, 'index']);
        Route::post('/festivals/{festival}/divisions', [DivisionController::class, 'store']);
        Route::get('/festivals/{festival}/divisions/{division}', [DivisionController::class, 'show']);
        Route::match(['put', 'patch'], '/festivals/{festival}/divisions/{division}', [DivisionController::class, 'update']);
        Route::delete('/festivals/{festival}/divisions/{division}', [DivisionController::class, 'destroy']);

        // Shift Penugasan Tugas Panitia
        Route::get('/committee-tasks', [CommitteeTaskController::class, 'index']);
        Route::post('/committee-tasks', [CommitteeTaskController::class, 'store']);
        Route::get('/committee-tasks/{task}', [CommitteeTaskController::class, 'show']);
        Route::match(['put', 'patch'], '/committee-tasks/{task}', [CommitteeTaskController::class, 'update']);
        Route::delete('/committee-tasks/{task}', [CommitteeTaskController::class, 'destroy']);
        Route::post('/committee-tasks/{task}/check-in', [CommitteeTaskController::class, 'checkIn']);
        Route::post('/committee-tasks/{task}/complete', [CommitteeTaskController::class, 'complete']);

        // ── Fitur 1: Juri, Kriteria & Penilaian Karya (Dev 2) ─────────────────
        Route::get('/judges', [JuriController::class, 'index']);
        Route::post('/judges', [JuriController::class, 'store']);
        Route::get('/judges/{juri}', [JuriController::class, 'show']);
        Route::match(['put', 'patch'], '/judges/{juri}', [JuriController::class, 'update']);
        Route::delete('/judges/{juri}', [JuriController::class, 'destroy']);

        Route::get('/festivals/{festival}/judging-criteria', [KriteriaPenilaianController::class, 'index']);
        Route::post('/festivals/{festival}/judging-criteria', [KriteriaPenilaianController::class, 'store']);
        Route::get('/judging-criteria', [KriteriaPenilaianController::class, 'index']);
        Route::post('/judging-criteria', [KriteriaPenilaianController::class, 'store']);
        Route::get('/judging-criteria/{kriteriaPenilaian}', [KriteriaPenilaianController::class, 'show']);
        Route::match(['put', 'patch'], '/judging-criteria/{kriteriaPenilaian}', [KriteriaPenilaianController::class, 'update']);
        Route::delete('/judging-criteria/{kriteriaPenilaian}', [KriteriaPenilaianController::class, 'destroy']);

        Route::get('/judge-schedules', [JuriController::class, 'listSchedules']);
        Route::post('/judge-schedules', [JuriController::class, 'assignSchedule']);
        Route::delete('/judge-schedules', [JuriController::class, 'unassignSchedule']);

        Route::get('/judge/works', [AssessmentController::class, 'judgeWorks']);
        Route::get('/assessments', [AssessmentController::class, 'index']);
        Route::post('/assessments', [AssessmentController::class, 'store']);
        Route::get('/assessments/{penilaian}', [AssessmentController::class, 'show']);
        Route::match(['put', 'patch'], '/assessments/{penilaian}', [AssessmentController::class, 'update']);
        Route::post('/assessments/{penilaian}/finalize', [AssessmentController::class, 'finalize']);
        Route::post('/assessments/{penilaian}/lock', [AssessmentController::class, 'finalize']);

        // ── Fitur 2: Lokasi & Jadwal Acara (Dev 2) ────────────────────────────
        Route::get('/locations', [LocationScheduleController::class, 'indexLocations']);
        Route::post('/locations', [LocationScheduleController::class, 'storeLocation']);
        Route::get('/locations/{lokasi}', [LocationScheduleController::class, 'showLocation']);
        Route::match(['put', 'patch'], '/locations/{lokasi}', [LocationScheduleController::class, 'updateLocation']);
        Route::delete('/locations/{lokasi}', [LocationScheduleController::class, 'destroyLocation']);

        Route::get('/schedules', [LocationScheduleController::class, 'indexSchedules']);
        Route::post('/schedules', [LocationScheduleController::class, 'storeSchedule']);
        Route::get('/schedules/{jadwal}', [LocationScheduleController::class, 'showSchedule']);
        Route::match(['put', 'patch'], '/schedules/{jadwal}', [LocationScheduleController::class, 'updateSchedule']);
        Route::delete('/schedules/{jadwal}', [LocationScheduleController::class, 'destroySchedule']);

        // ── Fitur 3 & 4: Sponsor & Mitra (Dev 2) ──────────────────────────────
        Route::get('/sponsors', [SponsorPartnerController::class, 'indexSponsors']);
        Route::post('/sponsors', [SponsorPartnerController::class, 'storeSponsor']);
        Route::get('/sponsors/{sponsor}', [SponsorPartnerController::class, 'showSponsor']);
        Route::match(['put', 'patch'], '/sponsors/{sponsor}', [SponsorPartnerController::class, 'updateSponsor']);
        Route::delete('/sponsors/{sponsor}', [SponsorPartnerController::class, 'destroySponsor']);

        Route::get('/festivals/{festival}/sponsors', [SponsorPartnerController::class, 'indexFestivalSponsors']);
        Route::post('/festivals/{festival}/sponsors', [SponsorPartnerController::class, 'attachFestivalSponsor']);
        Route::match(['put', 'patch'], '/festivals/{festival}/sponsors/{sponsor}', [SponsorPartnerController::class, 'updateFestivalSponsor']);
        Route::delete('/festivals/{festival}/sponsors/{sponsor}', [SponsorPartnerController::class, 'detachFestivalSponsor']);

        Route::get('/partners', [SponsorPartnerController::class, 'indexPartners']);
        Route::post('/partners', [SponsorPartnerController::class, 'storePartner']);
        Route::get('/partners/{mitra}', [SponsorPartnerController::class, 'showPartner']);
        Route::match(['put', 'patch'], '/partners/{mitra}', [SponsorPartnerController::class, 'updatePartner']);
        Route::delete('/partners/{mitra}', [SponsorPartnerController::class, 'destroyPartner']);

        Route::get('/festivals/{festival}/partners', [SponsorPartnerController::class, 'indexFestivalPartners']);
        Route::post('/festivals/{festival}/partners', [SponsorPartnerController::class, 'attachFestivalPartner']);
        Route::match(['put', 'patch'], '/festivals/{festival}/partners/{mitra}', [SponsorPartnerController::class, 'updateFestivalPartner']);
        Route::delete('/festivals/{festival}/partners/{mitra}', [SponsorPartnerController::class, 'detachFestivalPartner']);

        Route::get('/partners/{mitra}/contacts', [SponsorPartnerController::class, 'indexPartnerContacts']);
        Route::post('/partners/{mitra}/contacts', [SponsorPartnerController::class, 'storePartnerContact']);
        Route::match(['put', 'patch'], '/partners/{mitra}/contacts/{kontak}', [SponsorPartnerController::class, 'updatePartnerContact']);
        Route::delete('/partners/{mitra}/contacts/{kontak}', [SponsorPartnerController::class, 'destroyPartnerContact']);

        // ── Fitur 5: Zona Booth, Booth & Penghuni (Dev 2) ─────────────────────
        Route::get('/booth-zones', [BoothController::class, 'indexZones']);
        Route::post('/booth-zones', [BoothController::class, 'storeZone']);
        Route::get('/booth-zones/{zona}', [BoothController::class, 'showZone']);
        Route::match(['put', 'patch'], '/booth-zones/{zona}', [BoothController::class, 'updateZone']);
        Route::delete('/booth-zones/{zona}', [BoothController::class, 'destroyZone']);

        Route::get('/booths', [BoothController::class, 'indexBooths']);
        Route::post('/booths', [BoothController::class, 'storeBooth']);
        Route::get('/booths/{booth}', [BoothController::class, 'showBooth']);
        Route::match(['put', 'patch'], '/booths/{booth}', [BoothController::class, 'updateBooth']);
        Route::delete('/booths/{booth}', [BoothController::class, 'destroyBooth']);

        Route::get('/booths/{booth}/occupants', [BoothController::class, 'indexOccupants']);
        Route::post('/booths/{booth}/occupants', [BoothController::class, 'allocateOccupant']);
        Route::delete('/booths/{booth}/occupants/{occupant}', [BoothController::class, 'removeOccupant']);
        Route::post('/booth-occupants/{occupant}/check-in', [BoothController::class, 'checkInOccupant']);
        Route::get('/booths/{booth}/technical-requirements', [BoothController::class, 'indexTechnicalRequirements']);
        Route::post('/booths/{booth}/technical-requirements', [BoothController::class, 'storeTechnicalRequirement']);
        Route::match(['put', 'patch'], '/booths/{booth}/technical-requirements/{requirement}', [BoothController::class, 'updateTechnicalRequirement']);
        Route::delete('/booths/{booth}/technical-requirements/{requirement}', [BoothController::class, 'destroyTechnicalRequirement']);

        // ── Fitur 6: Pengunjung, Check-in/out & Interaksi Karya (Dev 2) ───────
        Route::get('/visitor-registrations', [VisitorController::class, 'indexRegistrations']);
        Route::get('/visitor-registrations/{registration}', [VisitorController::class, 'showRegistration']);
        Route::get('/visitor-registrations/{registration}/qr', [VisitorController::class, 'showQr']);

        Route::post('/visits/check-in', [VisitorController::class, 'checkIn']);
        Route::post('/visits/check-out', [VisitorController::class, 'checkOut']);
        Route::get('/visits', [VisitorController::class, 'indexVisits']);
        Route::get('/festivals/{festival}/visitor-statistics', [VisitorController::class, 'statistics']);

        Route::patch('/interactions/{interaksi}/moderate', [VisitorController::class, 'moderateInteraction']);
        Route::delete('/interactions/{interaksi}', [VisitorController::class, 'destroyInteraction']);

        // ── Fitur 7: Kolaborasi Karya & Tindak Lanjut H+30 (Dev 2) ────────────
        Route::get('/work-partnerships-summary', [WorkPartnershipController::class, 'summary']);
        Route::get('/work-partnerships', [WorkPartnershipController::class, 'index']);
        Route::post('/work-partnerships', [WorkPartnershipController::class, 'store']);
        Route::get('/work-partnerships/{partnership}', [WorkPartnershipController::class, 'show']);
        Route::match(['put', 'patch'], '/work-partnerships/{partnership}', [WorkPartnershipController::class, 'update']);
        Route::delete('/work-partnerships/{partnership}', [WorkPartnershipController::class, 'destroy']);

        Route::get('/work-partnerships/{partnership}/contributions', [WorkPartnershipController::class, 'indexContributions']);
        Route::post('/work-partnerships/{partnership}/contributions', [WorkPartnershipController::class, 'storeContribution']);
        Route::match(['put', 'patch'], '/work-partnerships/{partnership}/contributions/{contribution}', [WorkPartnershipController::class, 'updateContribution']);
        Route::delete('/work-partnerships/{partnership}/contributions/{contribution}', [WorkPartnershipController::class, 'destroyContribution']);

        Route::get('/work-partnerships/{partnership}/outcomes', [WorkPartnershipController::class, 'indexOutcomes']);
        Route::post('/work-partnerships/{partnership}/outcomes', [WorkPartnershipController::class, 'storeOutcome']);
        Route::match(['put', 'patch'], '/work-partnerships/{partnership}/outcomes/{outcome}', [WorkPartnershipController::class, 'updateOutcome']);
        Route::delete('/work-partnerships/{partnership}/outcomes/{outcome}', [WorkPartnershipController::class, 'destroyOutcome']);

        // ── Paket A: Keuangan (BR-06..08), Ekspor Laporan (UAT 12) & Audit Log (UAT 13) ─
        Route::get('/invoices', [FinanceController::class, 'indexInvoices']);
        Route::post('/invoices', [FinanceController::class, 'storeInvoice']);
        Route::get('/invoices/{tagihan}', [FinanceController::class, 'showInvoice']);
        Route::match(['put', 'patch'], '/invoices/{tagihan}', [FinanceController::class, 'updateInvoice']);

        Route::get('/payments', [FinanceController::class, 'indexPayments']);
        Route::post('/payments', [FinanceController::class, 'storePayment']);
        Route::get('/payments/{pembayaran}', [FinanceController::class, 'showPayment']);
        Route::post('/payments/{pembayaran}/verify', [FinanceController::class, 'verifyPayment']);
        Route::post('/payments/{pembayaran}/reject', [FinanceController::class, 'rejectPayment']);
        Route::post('/payments/{pembayaran}/allocate', [FinanceController::class, 'allocatePayment']);

        Route::get('/expenses', [FinanceController::class, 'indexExpenses']);
        Route::post('/expenses', [FinanceController::class, 'storeExpense']);
        Route::match(['put', 'patch'], '/expenses/{pengeluaran}', [FinanceController::class, 'updateExpense']);

        Route::get('/in-kind-supports', [FinanceController::class, 'indexInKind']);
        Route::post('/in-kind-supports', [FinanceController::class, 'storeInKind']);
        Route::match(['put', 'patch'], '/in-kind-supports/{support}', [FinanceController::class, 'updateInKind']);

        Route::get('/festivals/{festival}/finance-summary', [FinanceController::class, 'summary']);

        Route::get('/audit-logs', [ReportAuditController::class, 'indexAuditLogs']);
        Route::get('/audit-logs/{auditLog}', [ReportAuditController::class, 'showAuditLog']);
        Route::get('/exports/{type}', [ReportAuditController::class, 'exportCsv']);
    });
});
