<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointTransaction;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ReportService
{
    public function __construct(private readonly LeaderboardService $leaderboardService) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    public function generateDataset(string $reportType, array $filters): array
    {
        return match ($reportType) {
            'members' => $this->membersReport($filters),
            'activities' => $this->activitiesReport($filters),
            'attendances' => $this->attendancesReport($filters),
            'points' => $this->pointsReport($filters),
            'leaderboard' => $this->leaderboardReport($filters),
            'member_activities' => $this->memberActivitiesReport($filters),
            default => $this->membersReport($filters),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function renderPdfBinary(string $reportType, array $filters): string
    {
        $dataset = $this->generateDataset($reportType, $filters);
        $html = view('reports.pdf', [
            'dataset' => $dataset,
            'filters' => $filters,
            'generatedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function generateExcelTempFile(string $reportType, array $filters): string
    {
        $dataset = $this->generateDataset($reportType, $filters);

        $tmpDir = storage_path('app/private/exports');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $filePath = $tmpDir.DIRECTORY_SEPARATOR.'laporan_'.$reportType.'_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(4)).'.xlsx';

        $writer = new Writer;
        $writer->openToFile($filePath);
        $writer->addRow(Row::fromValues([$dataset['title'].' — POIN KADER IPNU & IPPNU Desa Nglarangan']));
        $writer->addRow(Row::fromValues(['Dicetak pada: '.now()->translatedFormat('d F Y, H:i').' WIB']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues($dataset['columns']));

        foreach ($dataset['rows'] as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $filePath;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    private function membersReport(array $filters): array
    {
        $query = Member::with('user')
            ->withSum('pointTransactions as total_points', 'points');

        if (! empty($filters['organization']) && in_array($filters['organization'], Organization::values(), true)) {
            $query->where('organization', $filters['organization']);
        }
        if (! empty($filters['start_date'])) {
            $query->whereDate('joined_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('joined_at', '<=', $filters['end_date']);
        }

        $rows = $query->orderBy('full_name')->get()->values()->map(fn (Member $m, int $i) => [
            $i + 1,
            $m->member_code ?? '-',
            $m->full_name,
            $m->organization->value,
            $m->user->username,
            $m->phone ?? '-',
            $m->joined_at->format('d/m/Y'),
            $m->status === 'active' ? 'Aktif' : 'Nonaktif',
            (int) ($m->total_points ?? 0),
        ])->all();

        return [
            'title' => 'Laporan Data Anggota',
            'columns' => ['No', 'ID Anggota', 'Nama Lengkap', 'Organisasi', 'Username', 'No. HP', 'Tgl Bergabung', 'Status', 'Total Poin'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    private function activitiesReport(array $filters): array
    {
        $query = Activity::with(['category', 'period'])
            ->withCount([
                'attendances as approved_count' => fn ($q) => $q->where('status', AttendanceStatus::Approved->value),
            ])
            ->notArchived();

        if (! empty($filters['period_id'])) {
            $query->where('period_id', $filters['period_id']);
        }
        if (! empty($filters['organization']) && in_array($filters['organization'], Organization::values(), true)) {
            $query->whereIn('target_organization', [$filters['organization'], 'GABUNGAN']);
        }
        if (! empty($filters['start_date'])) {
            $query->whereDate('activity_date', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('activity_date', '<=', $filters['end_date']);
        }

        $rows = $query->orderByDesc('activity_date')->get()->values()->map(fn (Activity $a, int $i) => [
            $i + 1,
            $a->title,
            $a->category->name,
            $a->activity_date->format('d/m/Y'),
            substr($a->start_time, 0, 5).' - '.substr($a->end_time, 0, 5),
            $a->location,
            $a->target_organization->label(),
            $a->status->label(),
            (int) $a->approved_count,
        ])->all();

        return [
            'title' => 'Laporan Kegiatan Organisasi',
            'columns' => ['No', 'Nama Kegiatan', 'Kategori', 'Tanggal', 'Waktu', 'Lokasi', 'Target', 'Status', 'Hadir Disetujui'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    private function attendancesReport(array $filters): array
    {
        $query = Attendance::with(['member', 'activity', 'verifier']);

        if (! empty($filters['activity_id'])) {
            $query->where('activity_id', $filters['activity_id']);
        }
        if (! empty($filters['period_id'])) {
            $query->whereHas('activity', fn ($q) => $q->where('period_id', $filters['period_id']));
        }
        if (! empty($filters['organization']) && in_array($filters['organization'], Organization::values(), true)) {
            $query->whereHas('member', fn ($q) => $q->where('organization', $filters['organization']));
        }
        if (! empty($filters['start_date'])) {
            $query->whereDate('checked_in_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('checked_in_at', '<=', $filters['end_date']);
        }

        $rows = $query->latest('checked_in_at')->get()->values()->map(fn (Attendance $att, int $i) => [
            $i + 1,
            $att->member->full_name,
            $att->member->organization->value,
            $att->activity->title,
            $att->checked_in_at->format('d/m/Y H:i'),
            ucfirst($att->participation_role),
            $att->status->label(),
            $att->verifier?->name ?? '-',
            $att->rejection_reason ?? '-',
        ])->all();

        return [
            'title' => 'Laporan Kehadiran Kader',
            'columns' => ['No', 'Nama Kader', 'Organisasi', 'Kegiatan', 'Waktu Check-in', 'Peran', 'Status', 'Verifikator', 'Catatan/Alasan'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    private function pointsReport(array $filters): array
    {
        $query = PointTransaction::with(['member', 'period', 'activity', 'creator']);

        if (! empty($filters['period_id'])) {
            $query->where('period_id', $filters['period_id']);
        }
        if (! empty($filters['activity_id'])) {
            $query->where('activity_id', $filters['activity_id']);
        }
        if (! empty($filters['organization']) && in_array($filters['organization'], Organization::values(), true)) {
            $query->whereHas('member', fn ($q) => $q->where('organization', $filters['organization']));
        }
        if (! empty($filters['start_date'])) {
            $query->whereDate('transacted_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('transacted_at', '<=', $filters['end_date']);
        }

        $rows = $query->latest('transacted_at')->get()->values()->map(fn (PointTransaction $tx, int $i) => [
            $i + 1,
            $tx->transacted_at->format('d/m/Y H:i'),
            $tx->member->full_name,
            $tx->member->organization->value,
            $tx->transaction_type->value,
            $tx->points,
            $tx->reason,
            $tx->period->name,
            $tx->creator->name,
        ])->all();

        return [
            'title' => 'Laporan Ledger Transaksi Poin',
            'columns' => ['No', 'Tanggal', 'Nama Kader', 'Organisasi', 'Jenis', 'Poin', 'Keterangan', 'Periode', 'Dicatat Oleh'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    private function leaderboardReport(array $filters): array
    {
        $period = ! empty($filters['period_id'])
            ? Period::find($filters['period_id'])
            : Period::current();

        $org = $filters['organization'] ?? null;

        if (! empty($filters['start_date'])) {
            $dt = Carbon::parse($filters['start_date']);
            $rankings = $this->leaderboardService->getMonthlyLeaderboard($dt->year, $dt->month, $org);
            $subtitle = 'Bulan '.$dt->translatedFormat('F Y');
        } elseif ($period) {
            $rankings = $this->leaderboardService->getPeriodLeaderboard($period, $org);
            $subtitle = $period->name;
        } else {
            $rankings = collect();
            $subtitle = '';
        }

        $rows = $rankings->map(fn ($r) => [
            $r->rank,
            $r->full_name,
            $r->organization->value,
            $r->member_code ?? '-',
            $r->approved_attendances,
            $r->total_points,
        ])->all();

        return [
            'title' => 'Laporan Leaderboard Kader'.($subtitle ? " ({$subtitle})" : ''),
            'columns' => ['Peringkat', 'Nama Kader', 'Organisasi', 'ID Anggota', 'Presensi Disetujui', 'Total Poin'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int>>}
     */
    private function memberActivitiesReport(array $filters): array
    {
        $query = Member::query()
            ->select([
                'members.id',
                'members.full_name',
                'members.organization',
                'members.status',
                DB::raw("COUNT(DISTINCT CASE WHEN attendances.status = 'approved' THEN attendances.activity_id END) as total_activities"),
                DB::raw("COUNT(CASE WHEN attendances.status = 'approved' THEN 1 END) as approved_attendances"),
                DB::raw("COUNT(CASE WHEN attendances.status = 'rejected' THEN 1 END) as rejected_attendances"),
            ])
            ->leftJoin('attendances', function ($join) use ($filters) {
                $join->on('members.id', '=', 'attendances.member_id');
                if (! empty($filters['start_date'])) {
                    $join->whereDate('attendances.checked_in_at', '>=', $filters['start_date']);
                }
                if (! empty($filters['end_date'])) {
                    $join->whereDate('attendances.checked_in_at', '<=', $filters['end_date']);
                }
            })
            ->groupBy('members.id', 'members.full_name', 'members.organization', 'members.status');

        if (! empty($filters['organization']) && in_array($filters['organization'], Organization::values(), true)) {
            $query->where('members.organization', $filters['organization']);
        }

        $members = $query->orderByDesc('approved_attendances')->orderBy('members.full_name')->get();

        $rows = $members->values()->map(fn ($m, int $i) => [
            $i + 1,
            $m->full_name,
            $m->organization->value,
            (int) $m->total_activities,
            (int) $m->approved_attendances,
            (int) $m->rejected_attendances,
            $m->totalPoints(! empty($filters['period_id']) ? (int) $filters['period_id'] : null),
        ])->all();

        return [
            'title' => 'Laporan Aktivitas Anggota',
            'columns' => ['No', 'Nama Kader', 'Organisasi', 'Kegiatan Diikuti', 'Presensi Disetujui', 'Presensi Ditolak', 'Total Poin'],
            'rows' => $rows,
        ];
    }
}
