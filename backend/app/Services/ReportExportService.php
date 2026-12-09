<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\AuditLog;
use App\Models\Booth;
use App\Models\Festival;
use App\Models\Karya;
use App\Models\PengunjungFestival;
use App\Models\Penilaian;
use App\Models\Tagihan;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        protected KeuanganService $keuanganService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Definisi role yang diizinkan mengakses masing-masing tipe ekspor laporan (UAT 12).
     *
     * @return array<int, string>
     */
    public function allowedRolesFor(string $type): array
    {
        return match ($type) {
            'works'       => ['super-admin', 'ketua-pelaksana', 'program-kurasi', 'sekretariat', 'publikasi', 'kampus-sekolah'],
            'assessments' => ['super-admin', 'ketua-pelaksana', 'program-kurasi'],
            'booths'      => ['super-admin', 'ketua-pelaksana', 'venue-teknis', 'industri-sponsor', 'sekretariat'],
            'visitors'    => ['super-admin', 'ketua-pelaksana', 'registrasi-layanan', 'sekretariat'],
            'finance'     => ['super-admin', 'ketua-pelaksana', 'keuangan'],
            'audit-logs'  => ['super-admin', 'ketua-pelaksana', 'sekretariat'],
            default       => throw new DomainException("Tipe ekspor laporan '{$type}' tidak dikenali.", 404),
        };
    }

    /**
     * Bangun dataset laporan konsisten antara dashboard & file ekspor (UAT 12).
     *
     * @return array{filename: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    public function buildReport(string $type, ?int $festivalId = null): array
    {
        $stamp = now()->format('Ymd-His');

        return match ($type) {
            'works'       => $this->buildWorksReport($festivalId, $stamp),
            'assessments' => $this->buildAssessmentsReport($festivalId, $stamp),
            'booths'      => $this->buildBoothsReport($festivalId, $stamp),
            'visitors'    => $this->buildVisitorsReport($festivalId, $stamp),
            'finance'     => $this->buildFinanceReport($festivalId, $stamp),
            'audit-logs'  => $this->buildAuditLogsReport($stamp),
            default       => throw new DomainException("Tipe ekspor laporan '{$type}' tidak dikenali.", 404),
        };
    }

    /**
     * Stream CSV UTF-8 BOM aman terhadap CSV formula injection.
     */
    public function streamCsv(string $type, ?int $festivalId = null): StreamedResponse
    {
        $report = $this->buildReport($type, $festivalId);

        $this->auditLogService->record(
            'report.exported',
            'ReportExport',
            null,
            ['type' => $type, 'festival_id' => $festivalId, 'row_count' => count($report['rows'])],
            "Ekspor laporan CSV '{$type}' ({$report['filename']})."
        );

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $report['headers']);

            foreach ($report['rows'] as $row) {
                $sanitized = array_map(static function (mixed $cell): string {
                    $value = (string) ($cell ?? '');
                    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        return "'" . $value;
                    }

                    return $value;
                }, $row);

                fputcsv($handle, $sanitized);
            }

            fclose($handle);
        }, $report['filename'], [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildWorksReport(?int $festivalId, string $stamp): array
    {
        $rows = Karya::query()
            ->with(['festival:id,nama', 'submitter:id,nama_lengkap,institusi'])
            ->when($festivalId !== null, fn ($q) => $q->where('festival_id', $festivalId))
            ->latest()
            ->get()
            ->map(fn (Karya $k): array => [
                $k->id,
                $k->festival?->nama,
                $k->judul,
                $k->kategori,
                $k->submitter?->nama_lengkap,
                $k->submitter?->institusi,
                $k->status,
                $k->skor_akhir,
                $k->persetujuan_publikasi ? 'Ya' : 'Tidak',
                $k->created_at?->toDateTimeString(),
            ])
            ->all();

        return [
            'filename' => "laporan-karya-{$stamp}.csv",
            'headers'  => ['ID', 'Festival', 'Judul Karya', 'Kategori', 'Pengusul', 'Institusi', 'Status Kurasi', 'Skor Akhir', 'Izin Publikasi', 'Dibuat'],
            'rows'     => $rows,
        ];
    }

    private function buildAssessmentsReport(?int $festivalId, string $stamp): array
    {
        $rows = Penilaian::query()
            ->with(['karya.festival:id,nama', 'juri:id,nama_lengkap,institusi'])
            ->when($festivalId !== null, fn ($q) => $q->whereHas('karya', fn ($sub) => $sub->where('festival_id', $festivalId)))
            ->orderByDesc('total_skor')
            ->get()
            ->map(fn (Penilaian $p): array => [
                $p->id,
                $p->karya?->festival?->nama,
                $p->karya?->judul,
                $p->juri?->nama_lengkap,
                $p->tahap,
                $p->total_skor,
                $p->karya?->skor_akhir,
                $p->status,
                $p->dinilai_pada?->toDateTimeString(),
            ])
            ->all();

        return [
            'filename' => "laporan-penilaian-{$stamp}.csv",
            'headers'  => ['ID', 'Festival', 'Judul Karya', 'Nama Juri', 'Tahap', 'Total Skor Juri', 'Skor Akhir Karya', 'Status', 'Waktu Final'],
            'rows'     => $rows,
        ];
    }

    private function buildBoothsReport(?int $festivalId, string $stamp): array
    {
        $rows = Booth::query()
            ->with(['festival:id,nama', 'zona:id,nama', 'penghunis', 'kebutuhanTeknis'])
            ->when($festivalId !== null, fn ($q) => $q->where('festival_id', $festivalId))
            ->orderBy('kode')
            ->get()
            ->map(fn (Booth $b): array => [
                $b->id,
                $b->festival?->nama,
                $b->zona?->nama,
                $b->kode,
                $b->tipe,
                $b->status,
                $b->penghunis->whereNotIn('status', ['batal', 'selesai'])->pluck('nama_tampil')->implode('; '),
                $b->kebutuhanTeknis->sum('daya_watt'),
                $b->ada_internet ? 'Ya' : 'Tidak',
            ])
            ->all();

        return [
            'filename' => "laporan-booth-{$stamp}.csv",
            'headers'  => ['ID', 'Festival', 'Zona', 'Kode Booth', 'Tipe', 'Status', 'Penghuni Aktif', 'Total Daya Teknis (Watt)', 'Internet'],
            'rows'     => $rows,
        ];
    }

    private function buildVisitorsReport(?int $festivalId, string $stamp): array
    {
        $rows = PengunjungFestival::query()
            ->with(['festival:id,nama', 'pengunjung'])
            ->withCount('kunjungan')
            ->when($festivalId !== null, fn ($q) => $q->where('festival_id', $festivalId))
            ->orderByDesc('terdaftar_pada')
            ->get()
            ->map(fn (PengunjungFestival $pf): array => [
                $pf->kode_tiket,
                $pf->festival?->nama,
                $pf->pengunjung?->nama_lengkap,
                $pf->pengunjung?->jenis,
                $pf->pengunjung?->institusi,
                $pf->jenis_tiket,
                $pf->mode_hadir,
                $pf->status,
                $pf->kunjungan_count,
                $pf->kunjungan_count > 0 ? 'Ya' : 'Belum',
                $pf->terdaftar_pada?->toDateTimeString(),
            ])
            ->all();

        return [
            'filename' => "laporan-pengunjung-{$stamp}.csv",
            'headers'  => ['Kode Tiket', 'Festival', 'Nama Pengunjung', 'Jenis', 'Institusi', 'Jenis Tiket', 'Mode Hadir', 'Status', 'Total Scan', 'Pengunjung Unik Hadir', 'Terdaftar Pada'],
            'rows'     => $rows,
        ];
    }

    private function buildFinanceReport(?int $festivalId, string $stamp): array
    {
        $rows = Tagihan::query()
            ->with('festival:id,nama')
            ->when($festivalId !== null, fn ($q) => $q->where('festival_id', $festivalId))
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Tagihan $t): array => [
                $t->nomor_tagihan,
                $t->festival?->nama,
                $t->nama_pembayar,
                $t->kategori,
                $t->jumlah_tagihan,
                $t->total_terbayar,
                max(0, round((float) $t->jumlah_tagihan - (float) $t->total_terbayar, 2)),
                $t->status,
                $t->jatuh_tempo?->format('Y-m-d'),
            ])
            ->all();

        if ($festivalId !== null) {
            $festival = Festival::find($festivalId);
            if ($festival) {
                $summary = $this->keuanganService->getFinancialSummary($festival);
                $rows[] = [
                    'RINGKASAN KAS',
                    $festival->nama,
                    'Penerimaan Kas Terverifikasi vs Pengeluaran Kas (In-Kind Terpisah BR-08)',
                    'ringkasan',
                    $summary['total_penerimaan_kas'],
                    $summary['total_pengeluaran_kas'],
                    $summary['saldo_kas'],
                    "In-Kind: {$summary['total_dukungan_in_kind']}",
                    now()->format('Y-m-d'),
                ];
            }
        }

        return [
            'filename' => "laporan-keuangan-{$stamp}.csv",
            'headers'  => ['Nomor Tagihan', 'Festival', 'Nama Pembayar', 'Kategori', 'Jumlah Tagihan', 'Total Terbayar', 'Sisa / Saldo', 'Status', 'Jatuh Tempo'],
            'rows'     => $rows,
        ];
    }

    private function buildAuditLogsReport(string $stamp): array
    {
        $rows = AuditLog::query()
            ->orderByDesc('created_at')
            ->limit(2000)
            ->get()
            ->map(fn (AuditLog $log): array => [
                $log->id,
                $log->created_at?->toDateTimeString(),
                $log->actor_name,
                $log->actor_role,
                $log->action,
                $log->auditable_type,
                $log->auditable_id,
                $log->description,
                $log->ip_address,
            ])
            ->all();

        return [
            'filename' => "laporan-audit-log-{$stamp}.csv",
            'headers'  => ['ID', 'Waktu', 'Aktor', 'Role', 'Aksi', 'Entitas', 'ID Entitas', 'Keterangan', 'IP'],
            'rows'     => $rows,
        ];
    }
}
