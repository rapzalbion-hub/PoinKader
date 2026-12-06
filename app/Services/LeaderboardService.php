<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Models\Member;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    /**
     * Leaderboard Bulanan: menghitung poin khusus bulan kalender (YYYY-MM).
     * Poin bulan sebelumnya tidak dibawa ke bulan berikutnya.
     *
     * @return Collection<int, object>
     */
    public function getMonthlyLeaderboard(int $year, int $month, ?string $organization = null, ?int $limit = null): Collection
    {
        $start = Carbon::create($year, $month, 1, 0, 0, 0)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return $this->buildLeaderboardQuery(
            startAt: $start,
            endAt: $end,
            periodId: null,
            organization: $organization,
            limit: $limit
        );
    }

    /**
     * Leaderboard Periode Kepengurusan (2 Tahun): menghitung total poin
     * pada periode terpilih dengan batas tanggal konsisten.
     *
     * @return Collection<int, object>
     */
    public function getPeriodLeaderboard(Period $period, ?string $organization = null, ?int $limit = null): Collection
    {
        $start = $period->start_date->copy()->startOfDay();
        $end = $period->end_date->copy()->endOfDay();

        return $this->buildLeaderboardQuery(
            startAt: $start,
            endAt: $end,
            periodId: $period->id,
            organization: $organization,
            limit: $limit
        );
    }

    /**
     * @return Collection<int, object>
     */
    private function buildLeaderboardQuery(
        Carbon $startAt,
        Carbon $endAt,
        ?int $periodId,
        ?string $organization,
        ?int $limit
    ): Collection {
        $pointsSub = DB::table('point_transactions')
            ->select(
                'member_id',
                DB::raw('SUM(points) as total_points'),
                DB::raw('MAX(transacted_at) as last_transacted_at')
            )
            ->whereBetween('transacted_at', [$startAt, $endAt])
            ->when($periodId !== null, fn ($q) => $q->where('period_id', $periodId))
            ->groupBy('member_id');

        $attendanceSub = DB::table('attendances')
            ->select(
                'member_id',
                DB::raw('COUNT(*) as approved_attendances')
            )
            ->where('status', AttendanceStatus::Approved->value)
            ->whereBetween('checked_in_at', [$startAt, $endAt])
            ->groupBy('member_id');

        $query = Member::query()
            ->select([
                'members.id',
                'members.full_name',
                'members.member_code',
                'members.organization',
                'members.photo_path',
                DB::raw('COALESCE(pts.total_points, 0) as total_points'),
                DB::raw('COALESCE(att.approved_attendances, 0) as approved_attendances'),
                'pts.last_transacted_at',
            ])
            ->leftJoinSub($pointsSub, 'pts', 'members.id', '=', 'pts.member_id')
            ->leftJoinSub($attendanceSub, 'att', 'members.id', '=', 'att.member_id')
            ->where('members.status', 'active')
            ->when(
                $organization && in_array($organization, Organization::values(), true),
                fn ($q) => $q->where('members.organization', $organization)
            )
            // Tie-breaker konsisten:
            // 1. Total poin tertinggi (DESC)
            // 2. Presensi disetujui terbanyak (DESC)
            // 3. Waktu pencapaian poin terakhir lebih awal (ASC, nulls last)
            // 4. Urutan nama abjad (ASC)
            ->orderByDesc(DB::raw('COALESCE(pts.total_points, 0)'))
            ->orderByDesc(DB::raw('COALESCE(att.approved_attendances, 0)'))
            ->orderByRaw('pts.last_transacted_at ASC NULLS LAST')
            ->orderBy('members.full_name');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->values()->map(function ($row, int $index) {
            $row->rank = $index + 1;
            $row->total_points = (int) $row->total_points;
            $row->approved_attendances = (int) $row->approved_attendances;

            return $row;
        });
    }
}
