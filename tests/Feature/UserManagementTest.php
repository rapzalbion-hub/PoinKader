<?php

namespace Tests\Feature;

use App\Enums\Organization;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);
    }

    public function test_admin_utama_dapat_membuat_mengedit_dan_menonaktifkan_pengurus(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.pengurus.store'), [
                'name' => 'Ahmad Pengurus',
                'username' => 'pengurus_ahmad',
                'email' => 'ahmad.pengurus@nglarangan.id',
                'password' => 'Rahasia#123',
                'password_confirmation' => 'Rahasia#123',
            ])
            ->assertRedirect(route('admin.pengurus.index'));

        $pengurus = User::where('username', 'pengurus_ahmad')->firstOrFail();
        $this->assertSame(UserRole::Pengurus, $pengurus->role);

        $this->actingAs($admin)
            ->patch(route('admin.pengurus.toggle-status', $pengurus))
            ->assertSessionHas('success');

        $this->assertFalse($pengurus->fresh()->is_active);
    }

    public function test_pengurus_tidak_dapat_mengakses_atau_membuat_akun_pengurus(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)->get(route('admin.pengurus.index'))->assertForbidden();
        $this->actingAs($pengurus)->post(route('admin.pengurus.store'), [
            'name' => 'Pengurus Ilegal',
            'username' => 'ilegal_pengurus',
            'email' => 'ilegal@nglarangan.id',
            'password' => 'Rahasia#123',
            'password_confirmation' => 'Rahasia#123',
        ])->assertForbidden();
    }

    public function test_pengurus_dapat_membuat_dan_memfilter_anggota(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)
            ->post(route('pengurus.members.store'), [
                'full_name' => 'Siti Fatimah',
                'username' => 'siti_ippnu',
                'email' => 'siti@nglarangan.id',
                'password' => 'Kader#1234',
                'password_confirmation' => 'Kader#1234',
                'member_code' => 'IPPNU-001',
                'organization' => Organization::IPPNU->value,
                'phone' => '081234567890',
                'address' => 'Desa Nglarangan RT 01',
                'joined_at' => '2026-01-10',
            ])
            ->assertRedirect();

        $member = Member::where('member_code', 'IPPNU-001')->firstOrFail();
        $this->assertSame(Organization::IPPNU, $member->organization);
        $this->assertSame('P', $member->gender);

        Member::factory()->ipnu()->create(['full_name' => 'Budi Santoso']);

        $response = $this->actingAs($pengurus)
            ->get(route('pengurus.members.index', ['organization' => 'IPPNU']));

        $response->assertOk();
        $response->assertSee('Siti Fatimah');
        $response->assertDontSee('Budi Santoso');
    }

    public function test_anggota_tidak_dapat_mengakses_manajemen_anggota_atau_pengurus(): void
    {
        $member = Member::factory()->ipnu()->create();

        $this->actingAs($member->user)->get(route('admin.members.index'))->assertForbidden();
        $this->actingAs($member->user)->get(route('pengurus.members.index'))->assertForbidden();
        $this->actingAs($member->user)->get(route('admin.pengurus.index'))->assertForbidden();
    }

    public function test_anggota_dapat_melihat_dashboard_dan_memperbarui_profil_sendiri(): void
    {
        $member = Member::factory()->ipnu()->create(['full_name' => 'Rizki Pratama']);

        $this->actingAs($member->user)
            ->get(route('anggota.dashboard'))
            ->assertOk()
            ->assertSee('Rizki Pratama')
            ->assertSee('IPNU');

        $this->actingAs($member->user)
            ->put(route('anggota.profile.update'), [
                'name' => 'Rizki Pratama Putra',
                'email' => $member->user->email,
                'phone' => '08999999999',
                'address' => 'Desa Nglarangan RW 02',
            ])
            ->assertSessionHas('success');

        $this->assertSame('Rizki Pratama Putra', $member->fresh()->full_name);
    }
}
