<?php

namespace Tests\Feature;

use App\Enums\PointTransactionType;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\Badge;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\BadgeService;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadgeAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);
    }

    public function test_badge_otomatis_dan_manual_berfungsi_serta_mengirim_notifikasi(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $member = Member::factory()->ipnu()->create();
        $period = Period::current();

        // Beri 100 poin -> harus otomatis membuka badge "Kader Aktif" (min_points = 100)
        PointTransaction::create([
            'member_id' => $member->id,
            'period_id' => $period->id,
            'transaction_type' => PointTransactionType::Adjustment,
            'points' => 100,
            'reason' => 'Pengujian ambang batas badge otomatis',
            'transacted_at' => now(),
            'created_by' => $admin->id,
        ]);

        $awarded = app(BadgeService::class)->evaluateAndAwardAutomaticBadges($member, $period);
        $this->assertNotEmpty($awarded);
        $this->assertTrue($member->badges()->where('code', 'kader-aktif')->exists());
        $this->assertTrue(AppNotification::where('user_id', $member->user_id)->where('type', 'badge_awarded')->exists());

        // Admin memberikan badge manual "Kontributor Terbaik"
        $manualBadge = Badge::where('code', 'kontributor-terbaik')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.badges.award'), [
                'member_id' => $member->id,
                'badge_id' => $manualBadge->id,
                'award_reason' => 'Kontribusi terbaik bulan ini',
            ])
            ->assertSessionHas('success');

        $this->assertTrue($member->badges()->where('code', 'kontributor-terbaik')->exists());
    }

    public function test_anggota_hanya_boleh_mengakses_notifikasi_miliknya_sendiri_anti_idor(): void
    {
        $memberA = Member::factory()->ipnu()->create();
        $memberB = Member::factory()->ippnu()->create();

        $notifB = AppNotification::create([
            'user_id' => $memberB->user_id,
            'type' => 'points_earned',
            'title' => 'Poin Rahasia B',
            'message' => 'Hanya untuk B',
        ]);

        // Anggota A mencoba menandai baca notifikasi milik Anggota B -> 403 Forbidden
        $this->actingAs($memberA->user)
            ->patch(route('anggota.notifications.read', $notifB))
            ->assertForbidden();

        $this->assertNull($notifB->fresh()->read_at);

        // Anggota B boleh menandai baca miliknya sendiri
        $this->actingAs($memberB->user)
            ->patch(route('anggota.notifications.read', $notifB))
            ->assertSessionHas('success');

        $this->assertNotNull($notifB->fresh()->read_at);
    }

    public function test_pengurus_tidak_dapat_mengelola_master_badge(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)->get(route('admin.badges.index'))->assertForbidden();
        $this->actingAs($pengurus)->post(route('admin.badges.store'), ['name' => 'Ilegal'])->assertForbidden();
    }
}
