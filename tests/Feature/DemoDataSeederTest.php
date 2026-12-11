<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\PointTransactionType;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Badge;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\QrAttendanceSession;
use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeders_create_complete_idempotent_data_and_valid_point_ledger(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(35, User::count());
        $this->assertSame(34, Member::count());
        $this->assertSame(7, ActivityCategory::count());
        $this->assertSame(9, PointRule::count());
        $this->assertSame(15, Activity::count());
        $this->assertSame(2, Period::count());
        $this->assertSame(8, Badge::count());
        $this->assertSame(15, Member::where('organization', 'IPNU')->whereHas('user', fn ($q) => $q->where('role', 'anggota'))->count());
        $this->assertSame(15, Member::where('organization', 'IPPNU')->whereHas('user', fn ($q) => $q->where('role', 'anggota'))->count());
        $this->assertSame(11, QrAttendanceSession::count());
        $this->assertSame(48, Attendance::count());
        $this->assertSame(36, AppNotification::count());
        $this->assertGreaterThanOrEqual(30, AuditLog::count());

        $this->assertSame(0, PointTransaction::whereIn('transaction_type', [PointTransactionType::Earn->value])
            ->whereHas('attendance', fn ($q) => $q->where('status', AttendanceStatus::Pending->value))->count());
        $approved = Attendance::where('status', AttendanceStatus::Approved->value)->get();
        $this->assertNotEmpty($approved);
        foreach ($approved as $attendance) {
            $this->assertSame(1, $attendance->pointTransactions()->where('transaction_type', PointTransactionType::Earn->value)->count());
            $this->assertNotNull($attendance->verified_by);
        }
        $this->assertSame(0, Attendance::where('status', AttendanceStatus::Rejected->value)->whereNull('rejection_reason')->count());
        $this->assertSame(0, Attendance::whereNull('verified_by')->whereIn('status', [AttendanceStatus::Approved->value, AttendanceStatus::Rejected->value])->count());
        $this->assertSame(Attendance::count(), Attendance::all()->map(fn ($row) => $row->qr_session_id.'-'.$row->member_id)->unique()->count());
        foreach (Attendance::with(['activity', 'member'])->get() as $attendance) {
            $this->assertTrue($attendance->activity->target_organization->allowsOrganization($attendance->member->organization));
        }
        $this->assertGreaterThan(0, PointTransaction::where('transaction_type', PointTransactionType::Adjustment->value)->count());
        $this->assertGreaterThan(0, PointTransaction::where('transaction_type', PointTransactionType::Reversal->value)->whereNotNull('reversed_transaction_id')->count());

        foreach (User::orderBy('username')->get() as $user) {
            $this->assertTrue(Hash::check('password123', $user->password));
            $response = $this->post(route('login.attempt'), ['login' => $user->username, 'password' => 'password123']);
            $response->assertRedirect(route($user->dashboardRouteName()));
            $this->post(route('logout'));
        }

        $adminUser = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($adminUser)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($adminUser)->get(route('admin.audit-logs.index'))->assertOk();
        $this->actingAs(User::where('username', 'pengurus.ipnu1')->firstOrFail())->get(route('pengurus.dashboard'))->assertOk();
        $memberUser = User::where('username', 'anggota.ipnu01')->firstOrFail();
        $this->actingAs($memberUser)->get(route('anggota.dashboard'))->assertOk();
        $this->actingAs($memberUser)->get(route('anggota.notifications.index'))->assertOk();
        $this->actingAs($memberUser)->get(route('admin.dashboard'))->assertForbidden();

        $leaderboard = app(LeaderboardService::class);
        $this->assertNotEmpty($leaderboard->getMonthlyLeaderboard((int) now()->format('Y'), (int) now()->format('n')));
        $archive = Period::where('status', 'archived')->firstOrFail();
        $this->assertNotEmpty($leaderboard->getPeriodLeaderboard($archive));
    }
}
