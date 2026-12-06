<?php

namespace Tests\Feature;

use App\Enums\PointTransactionType;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\LeaderboardService;
use Carbon\Carbon;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointsAndLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Period $activePeriod;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);

        $this->admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $this->activePeriod = Period::current();
    }

    public function test_admin_dapat_mengubah_aturan_poin_dan_koreksi_ledger_sedangkan_pengurus_ditolak(): void
    {
        $rule = PointRule::where('code', 'rapat')->firstOrFail();
        $pengurus = User::factory()->pengurus()->create();
        $member = Member::factory()->ipnu()->create();

        // Pengurus dilarang mengubah aturan poin global & melakukan penyesuaian manual
        $this->actingAs($pengurus)->put(route('admin.point-rules.update', $rule), [
            'name' => 'Rapat',
            'points' => 99,
        ])->assertForbidden();

        $this->actingAs($pengurus)->post(route('admin.points.adjust'), [
            'member_id' => $member->id,
            'period_id' => $this->activePeriod->id,
            'points' => 50,
            'reason' => 'Ilegal',
        ])->assertForbidden();

        // Admin Utama boleh mengubah aturan poin
        $this->actingAs($this->admin)->put(route('admin.point-rules.update', $rule), [
            'name' => 'Kehadiran Rapat',
            'points' => 12,
            'is_active' => 1,
        ])->assertSessionHas('success');
        $this->assertSame(12, $rule->fresh()->points);

        // Admin Utama melakukan penyesuaian manual +25 poin lalu reversal
        $this->actingAs($this->admin)->post(route('admin.points.adjust'), [
            'member_id' => $member->id,
            'period_id' => $this->activePeriod->id,
            'points' => 25,
            'reason' => 'Apresiasi kontribusi dokumentasi acara',
        ])->assertSessionHas('success');

        $this->assertSame(25, $member->totalPoints());

        $tx = PointTransaction::where('member_id', $member->id)->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.points.reverse', $tx), [
            'reason' => 'Salah pilih anggota pada penyesuaian manual',
        ])->assertSessionHas('success');

        $this->assertSame(0, $member->totalPoints());
        $this->assertSame(2, PointTransaction::where('member_id', $member->id)->count());
    }

    public function test_leaderboard_bulanan_tidak_membawa_poin_bulan_sebelumnya_dan_mendukung_filter_organisasi(): void
    {
        $ipnuA = Member::factory()->ipnu()->create(['full_name' => 'Ahmad IPNU']);
        $ippnuB = Member::factory()->ippnu()->create(['full_name' => 'Aisyah IPPNU']);

        $currentMonth = Carbon::create(2026, 6, 15, 10, 0, 0);
        $previousMonth = Carbon::create(2026, 5, 20, 10, 0, 0);

        // Bulan Mei: Ahmad dapat 100 poin (TIDAK boleh masuk Juni!)
        PointTransaction::create([
            'member_id' => $ipnuA->id,
            'period_id' => $this->activePeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 100,
            'reason' => 'Kegiatan Mei',
            'transacted_at' => $previousMonth,
            'created_by' => $this->admin->id,
        ]);

        // Bulan Juni: Ahmad dapat 15, Aisyah dapat 30
        PointTransaction::create([
            'member_id' => $ipnuA->id,
            'period_id' => $this->activePeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 15,
            'reason' => 'Kegiatan Juni',
            'transacted_at' => $currentMonth,
            'created_by' => $this->admin->id,
        ]);

        PointTransaction::create([
            'member_id' => $ippnuB->id,
            'period_id' => $this->activePeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 30,
            'reason' => 'Kegiatan Juni',
            'transacted_at' => $currentMonth,
            'created_by' => $this->admin->id,
        ]);

        $service = app(LeaderboardService::class);
        $juneCombined = $service->getMonthlyLeaderboard(2026, 6);

        $this->assertSame($ippnuB->id, $juneCombined[0]->id);
        $this->assertSame(30, $juneCombined[0]->total_points);
        $this->assertSame($ipnuA->id, $juneCombined[1]->id);
        $this->assertSame(15, $juneCombined[1]->total_points); // 100 poin Mei tidak terbawa!

        // Filter khusus IPNU
        $juneIpnu = $service->getMonthlyLeaderboard(2026, 6, 'IPNU');
        $this->assertCount(1, $juneIpnu);
        $this->assertSame($ipnuA->id, $juneIpnu[0]->id);
    }

    public function test_leaderboard_periode_dua_tahun_menjaga_riwayat_periode_lama(): void
    {
        $oldPeriod = Period::create([
            'name' => 'Periode Kepengurusan 2023–2025',
            'start_date' => '2023-01-01',
            'end_date' => '2024-12-31',
            'status' => 'archived',
            'is_active' => false,
            'created_by' => $this->admin->id,
        ]);

        $memberA = Member::factory()->ipnu()->create(['full_name' => 'Kader Senior']);
        $memberB = Member::factory()->ippnu()->create(['full_name' => 'Kader Baru']);

        // Transaksi periode lama (2024)
        PointTransaction::create([
            'member_id' => $memberA->id,
            'period_id' => $oldPeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 80,
            'reason' => 'Kegiatan 2024',
            'transacted_at' => Carbon::create(2024, 8, 10, 9, 0, 0),
            'created_by' => $this->admin->id,
        ]);

        // Transaksi periode aktif (2026)
        PointTransaction::create([
            'member_id' => $memberB->id,
            'period_id' => $this->activePeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 45,
            'reason' => 'Kegiatan 2026',
            'transacted_at' => $this->activePeriod->start_date->copy()->addMonths(2),
            'created_by' => $this->admin->id,
        ]);

        $service = app(LeaderboardService::class);

        $oldBoard = $service->getPeriodLeaderboard($oldPeriod);
        $this->assertSame($memberA->id, $oldBoard[0]->id);
        $this->assertSame(80, $oldBoard[0]->total_points);

        $activeBoard = $service->getPeriodLeaderboard($this->activePeriod);
        $this->assertSame($memberB->id, $activeBoard[0]->id);
        $this->assertSame(45, $activeBoard[0]->total_points);
    }

    public function test_tie_breaker_leaderboard_konsisten_untuk_poin_sama(): void
    {
        $memberEarly = Member::factory()->ipnu()->create(['full_name' => 'Zainal Awal']);
        $memberLate = Member::factory()->ipnu()->create(['full_name' => 'Ahmad Akhir']);

        // Poin sama (20), tetapi Zainal mencapai skor lebih awal
        PointTransaction::create([
            'member_id' => $memberEarly->id,
            'period_id' => $this->activePeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 20,
            'reason' => 'Lebih awal',
            'transacted_at' => Carbon::create(2026, 7, 1, 10, 0, 0),
            'created_by' => $this->admin->id,
        ]);

        PointTransaction::create([
            'member_id' => $memberLate->id,
            'period_id' => $this->activePeriod->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => 20,
            'reason' => 'Lebih akhir',
            'transacted_at' => Carbon::create(2026, 7, 5, 10, 0, 0),
            'created_by' => $this->admin->id,
        ]);

        $board = app(LeaderboardService::class)->getMonthlyLeaderboard(2026, 7);
        $this->assertSame($memberEarly->id, $board[0]->id);
        $this->assertSame($memberLate->id, $board[1]->id);
    }
}
