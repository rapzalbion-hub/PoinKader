<?php

namespace Tests\Feature;

use App\Enums\Organization;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);
    }

    public function test_admin_utama_dapat_mengangkat_anggota_menjadi_pengurus_dan_menonaktifkannya(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $member = Member::factory()->ipnu()->create([
            'full_name' => 'Ahmad Kader Aktif',
            'member_code' => 'IPNU-2026-0001',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pengurus.store'), [
                'member_id' => $member->id,
            ])
            ->assertRedirect(route('admin.pengurus.index'));

        $pengurus = $member->user->fresh();
        $this->assertSame(UserRole::Pengurus, $pengurus->role);
        $this->assertSame('Ahmad Kader Aktif', $pengurus->name);

        // Tidak dapat diangkat dua kali sebagai Pengurus
        $this->actingAs($admin)
            ->post(route('admin.pengurus.store'), [
                'member_id' => $member->id,
            ])
            ->assertSessionHasErrors('member_id');

        $this->actingAs($admin)
            ->patch(route('admin.pengurus.toggle-status', $pengurus))
            ->assertSessionHas('success');

        $this->assertFalse($pengurus->fresh()->is_active);
    }

    public function test_pengurus_tidak_dapat_mengakses_atau_mengangkat_pengurus(): void
    {
        $pengurus = User::factory()->pengurus()->create();
        $member = Member::factory()->ippnu()->create();

        $this->actingAs($pengurus)->get(route('admin.pengurus.index'))->assertForbidden();
        $this->actingAs($pengurus)->post(route('admin.pengurus.store'), [
            'member_id' => $member->id,
        ])->assertForbidden();
    }

    public function test_pengurus_dapat_membuat_dan_memfilter_anggota(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)
            ->post(route('pengurus.members.store'), [
                'full_name' => 'Siti Fatimah',
                'email' => 'siti@nglarangan.id',
                'organization' => Organization::IPPNU->value,
                'phone' => '081234567890',
                'address' => 'Desa Nglarangan RT 01',
                'joined_at' => '2026-01-10',
            ])
            ->assertRedirect()
            ->assertSessionHas('generated_credentials', [
                'member_code' => 'IPPNU-2026-0001',
                'username' => 'siti_fatimah',
                'password' => 'siti7890',
            ]);

        $member = Member::with('user')->where('full_name', 'Siti Fatimah')->firstOrFail();
        $this->assertSame('IPPNU-2026-0001', $member->member_code);
        $this->assertSame('siti_fatimah', $member->user->username);
        $this->assertTrue(Hash::check('siti7890', $member->user->password));
        $this->assertSame(Organization::IPPNU, $member->organization);
        $this->assertSame('P', $member->gender);

        // Nama sama tetap mendapat username unik (_2), password otomatis dari nama depan + 4 digit akhir WA
        $this->actingAs($pengurus)
            ->post(route('pengurus.members.store'), [
                'full_name' => 'Siti Fatimah',
                'email' => 'siti2@nglarangan.id',
                'organization' => Organization::IPPNU->value,
                'phone' => '0857-1122-4321',
                'joined_at' => '2026-03-15',
            ])
            ->assertRedirect();

        $secondMember = Member::with('user')->where('member_code', 'IPPNU-2026-0002')->firstOrFail();
        $this->assertSame('siti_fatimah_2', $secondMember->user->username);
        $this->assertTrue(Hash::check('siti4321', $secondMember->user->password));

        Member::factory()->ipnu()->create(['full_name' => 'Budi Santoso']);

        $response = $this->actingAs($pengurus)
            ->get(route('pengurus.members.index', ['organization' => 'IPPNU']));

        $response->assertOk();
        $response->assertSee('Siti Fatimah');
        $response->assertDontSee('Budi Santoso');
    }

    public function test_pembuatan_anggota_menolak_nomor_wa_kurang_dari_4_digit(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)
            ->post(route('pengurus.members.store'), [
                'full_name' => 'Ahmad Kader',
                'email' => 'ahmad@nglarangan.id',
                'organization' => Organization::IPNU->value,
                'phone' => '081',
                'joined_at' => '2026-04-01',
            ])
            ->assertSessionHasErrors('phone');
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
