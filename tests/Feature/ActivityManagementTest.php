<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);
    }

    public function test_admin_dan_pengurus_dapat_membuat_kegiatan_dan_mengirim_notifikasi_sesuai_target(): void
    {
        $pengurus = User::factory()->pengurus()->create();
        $ipnuMember = Member::factory()->ipnu()->create();
        $ippnuMember = Member::factory()->ippnu()->create();
        $category = ActivityCategory::firstOrFail();

        $this->actingAs($pengurus)
            ->post(route('pengurus.activities.store'), [
                'category_id' => $category->id,
                'title' => 'Kajian Khusus Pelajar Putra',
                'description' => 'Kajian rutin kader IPNU Desa Nglarangan.',
                'activity_date' => now()->addDays(2)->toDateString(),
                'start_time' => '19:30',
                'end_time' => '21:00',
                'location' => 'Masjid Jami Nglarangan',
                'organizer' => 'PR IPNU Desa Nglarangan',
                'target_organization' => TargetOrganization::IPNU->value,
                'status' => ActivityStatus::Published->value,
            ])
            ->assertRedirect();

        $activity = Activity::where('title', 'Kajian Khusus Pelajar Putra')->firstOrFail();

        // Notifikasi terkirim hanya ke anggota IPNU
        $this->assertTrue(AppNotification::where('user_id', $ipnuMember->user_id)->where('type', 'activity_created')->exists());
        $this->assertFalse(AppNotification::where('user_id', $ippnuMember->user_id)->where('type', 'activity_created')->exists());

        // Anggota IPNU bisa melihat, Anggota IPPNU ditolak 403
        $this->actingAs($ipnuMember->user)->get(route('anggota.activities.show', $activity))->assertOk();
        $this->actingAs($ippnuMember->user)->get(route('anggota.activities.show', $activity))->assertForbidden();
    }

    public function test_anggota_tidak_dapat_melihat_kegiatan_draft(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $member = Member::factory()->ipnu()->create();
        $category = ActivityCategory::firstOrFail();
        $period = Period::current();

        $draft = Activity::create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'title' => 'Rencana Rapat Rahasia',
            'slug' => 'rencana-rapat-rahasia',
            'activity_date' => now()->addDays(5)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Balai Desa',
            'organizer' => 'PR IPNU-IPPNU',
            'target_organization' => TargetOrganization::Gabungan,
            'status' => ActivityStatus::Draft,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($member->user)->get(route('anggota.activities.show', $draft))->assertForbidden();
    }

    public function test_kegiatan_berriwayat_diarsipkan_bukan_dihapus_permanen(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $member = Member::factory()->ipnu()->create();
        $category = ActivityCategory::firstOrFail();
        $period = Period::current();

        $activity = Activity::create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'title' => 'Bakti Sosial Nglarangan',
            'slug' => 'bakti-sosial-nglarangan',
            'activity_date' => now()->toDateString(),
            'start_time' => '07:00',
            'end_time' => '10:00',
            'location' => 'Lapangan Desa',
            'organizer' => 'PR IPNU-IPPNU',
            'target_organization' => TargetOrganization::Gabungan,
            'status' => ActivityStatus::Completed,
            'created_by' => $admin->id,
        ]);

        $session = QrAttendanceSession::create([
            'activity_id' => $activity->id,
            'title' => 'Sesi 1',
            'token_hash' => hash('sha256', 'token-test-1'),
            'manual_code_hash' => hash('sha256', 'CODE1234'),
            'opened_by' => $admin->id,
            'opened_at' => now(),
            'expires_at' => now()->addHour(),
            'status' => 'open',
        ]);

        Attendance::create([
            'activity_id' => $activity->id,
            'qr_session_id' => $session->id,
            'member_id' => $member->id,
            'checked_in_at' => now(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.activities.destroy', $activity))
            ->assertRedirect(route('admin.activities.index'));

        $this->assertNotNull($activity->fresh()->archived_at);
    }

    public function test_pengurus_tidak_dapat_mengelola_kategori_kegiatan(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($pengurus)->post(route('admin.categories.store'), ['name' => 'Ilegal'])->assertForbidden();
    }
}
