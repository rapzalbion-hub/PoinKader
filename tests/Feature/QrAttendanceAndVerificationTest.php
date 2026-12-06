<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\PointTransactionType;
use App\Enums\TargetOrganization;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\QRCodeService;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrAttendanceAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengurus;

    private Activity $activity;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);

        $this->admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $this->pengurus = User::factory()->pengurus()->create();
        $category = ActivityCategory::where('slug', 'kajian')->firstOrFail();
        $rule = PointRule::where('code', 'kajian')->firstOrFail();

        $this->activity = Activity::create([
            'period_id' => Period::current()->id,
            'category_id' => $category->id,
            'point_rule_id' => $rule->id,
            'title' => 'Kajian Rutin Malam Jumat',
            'slug' => 'kajian-rutin-malam-jumat',
            'activity_date' => now()->toDateString(),
            'start_time' => '19:30',
            'end_time' => '21:00',
            'location' => 'Masjid Desa Nglarangan',
            'organizer' => 'PR IPNU-IPPNU Desa Nglarangan',
            'target_organization' => TargetOrganization::Gabungan,
            'status' => ActivityStatus::Ongoing,
            'created_by' => $this->pengurus->id,
        ]);
    }

    public function test_qr_code_valid_mencatat_pending_tanpa_poin_dan_mencegah_presensi_ganda(): void
    {
        $qrService = app(QRCodeService::class);
        $session = $qrService->openSession($this->activity, 'Sesi Utama', 60, $this->pengurus);
        $plainToken = $session->getPlainToken();
        $member = Member::factory()->ipnu()->create();

        // Scan QR pertama sukses -> Pending & poin masih 0
        $this->actingAs($member->user)
            ->post(route('anggota.scan.qr'), ['qr_token' => $plainToken])
            ->assertRedirect(route('anggota.attendances.index'))
            ->assertSessionHas('success');

        $attendance = Attendance::where('member_id', $member->id)->firstOrFail();
        $this->assertSame(AttendanceStatus::Pending, $attendance->status);
        $this->assertSame(0, $member->totalPoints());
        $this->assertSame(0, PointTransaction::where('attendance_id', $attendance->id)->count());

        // Scan QR kedua (duplikat) pada sesi sama harus ditolak
        $this->actingAs($member->user)
            ->post(route('anggota.scan.qr'), ['qr_token' => $plainToken])
            ->assertSessionHasErrors('qr_token');

        $this->assertSame(1, Attendance::where('member_id', $member->id)->count());
    }

    public function test_kode_manual_valid_mencatat_pending(): void
    {
        $qrService = app(QRCodeService::class);
        $session = $qrService->openSession($this->activity, 'Sesi Manual', 60, $this->pengurus);
        $manualCode = $session->getPlainManualCode();
        $member = Member::factory()->ippnu()->create();

        $this->actingAs($member->user)
            ->post(route('anggota.scan.manual'), ['manual_code' => $manualCode])
            ->assertRedirect(route('anggota.attendances.index'));

        $this->assertDatabaseHas('attendances', [
            'member_id' => $member->id,
            'qr_session_id' => $session->id,
            'check_in_method' => 'manual_code',
            'status' => AttendanceStatus::Pending->value,
        ]);
    }

    public function test_qr_code_kedaluwarsa_dan_ditutup_ditolak(): void
    {
        $qrService = app(QRCodeService::class);
        $expiredSession = $qrService->openSession($this->activity, 'Sesi Lama', 60, $this->pengurus);
        $expiredToken = $expiredSession->getPlainToken();
        $expiredSession->update(['expires_at' => now()->subMinute()]);

        $member = Member::factory()->ipnu()->create();

        $this->actingAs($member->user)
            ->post(route('anggota.scan.qr'), ['qr_token' => $expiredToken])
            ->assertSessionHasErrors('qr_token');

        $closedSession = $qrService->openSession($this->activity, 'Sesi Ditutup', 60, $this->pengurus);
        $closedToken = $closedSession->getPlainToken();
        $qrService->closeSession($closedSession, $this->pengurus);

        $this->actingAs($member->user)
            ->post(route('anggota.scan.qr'), ['qr_token' => $closedToken])
            ->assertSessionHasErrors('qr_token');
    }

    public function test_persetujuan_presensi_menghasilkan_poin_dan_idempotent_anti_poin_ganda(): void
    {
        $qrService = app(QRCodeService::class);
        $attendanceService = app(AttendanceService::class);
        $session = $qrService->openSession($this->activity, 'Sesi Utama', 60, $this->pengurus);
        $member = Member::factory()->ipnu()->create();

        $attendance = $attendanceService->checkInWithQrToken($member, $session->getPlainToken());

        // Setujui via HTTP endpoint Pengurus
        $this->actingAs($this->pengurus)
            ->patch(route('pengurus.attendances.approve', $attendance), [
                'participation_role' => 'peserta',
            ])
            ->assertSessionHas('success');

        $this->assertSame(AttendanceStatus::Approved, $attendance->fresh()->status);
        $this->assertSame($this->pengurus->id, $attendance->fresh()->verified_by);
        $this->assertSame(15, $member->totalPoints()); // Kajian = 15 poin

        // Panggil approve lagi (uji idempotency) -> poin tetap 15, tidak menjadi 30!
        $attendanceService->approve($attendance->fresh(), $this->admin);
        $this->assertSame(15, $member->totalPoints());
        $this->assertSame(
            1,
            PointTransaction::where('attendance_id', $attendance->id)
                ->where('transaction_type', PointTransactionType::Earn->value)
                ->count()
        );
    }

    public function test_penolakan_presensi_wajib_alasan_dan_tidak_menghasilkan_poin(): void
    {
        $qrService = app(QRCodeService::class);
        $attendanceService = app(AttendanceService::class);
        $session = $qrService->openSession($this->activity, 'Sesi Utama', 60, $this->pengurus);
        $member = Member::factory()->ippnu()->create();
        $attendance = $attendanceService->checkInWithQrToken($member, $session->getPlainToken());

        // Tolak tanpa alasan -> validation error
        $this->actingAs($this->pengurus)
            ->patch(route('pengurus.attendances.reject', $attendance), [
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        // Tolak dengan alasan valid
        $this->actingAs($this->pengurus)
            ->patch(route('pengurus.attendances.reject', $attendance), [
                'rejection_reason' => 'Tidak hadir di lokasi acara.',
            ])
            ->assertSessionHas('success');

        $attendance->refresh();
        $this->assertSame(AttendanceStatus::Rejected, $attendance->status);
        $this->assertSame('Tidak hadir di lokasi acara.', $attendance->rejection_reason);
        $this->assertSame(0, $member->totalPoints());
    }

    public function test_anggota_tidak_dapat_memverifikasi_presensi_atau_mengubah_poin(): void
    {
        $qrService = app(QRCodeService::class);
        $attendanceService = app(AttendanceService::class);
        $session = $qrService->openSession($this->activity, 'Sesi Utama', 60, $this->pengurus);
        $member = Member::factory()->ipnu()->create();
        $attendance = $attendanceService->checkInWithQrToken($member, $session->getPlainToken());

        $this->actingAs($member->user)
            ->patch(route('pengurus.attendances.approve', $attendance))
            ->assertForbidden();

        $this->actingAs($member->user)
            ->patch(route('admin.attendances.approve', $attendance))
            ->assertForbidden();
    }
}
