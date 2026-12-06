<?php

namespace Tests\Feature;

use App\Enums\PointTransactionType;
use App\Enums\UserRole;
use App\Models\ActivityCategory;
use App\Models\AuditLog;
use App\Models\Badge;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_dapat_diakses_publik(): void
    {
        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('POIN KADER');
    }

    public function test_tidak_ada_halaman_registrasi_publik(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_login_menggunakan_username_berhasil(): void
    {
        $admin = User::factory()->adminUtama()->create([
            'username' => 'admin_nglarangan',
            'password' => Hash::make('Rahasia#123'),
        ]);

        $response = $this->post(route('login.attempt'), [
            'login' => 'admin_nglarangan',
            'password' => 'Rahasia#123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_menggunakan_email_berhasil(): void
    {
        $pengurus = User::factory()->pengurus()->create([
            'email' => 'pengurus@nglarangan.id',
            'password' => Hash::make('Rahasia#123'),
        ]);

        $response = $this->post(route('login.attempt'), [
            'login' => 'pengurus@nglarangan.id',
            'password' => 'Rahasia#123',
        ]);

        $response->assertRedirect(route('pengurus.dashboard'));
        $this->assertAuthenticatedAs($pengurus);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->anggota()->create([
            'username' => 'kader_ipnu',
            'password' => Hash::make('Benar#123'),
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'login' => 'kader_ipnu',
            'password' => 'Salah#999',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak_saat_login(): void
    {
        User::factory()->anggota()->inactive()->create([
            'username' => 'kader_nonaktif',
            'password' => Hash::make('Benar#123'),
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'login' => 'kader_nonaktif',
            'password' => 'Benar#123',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_hak_akses_dashboard_tiap_role(): void
    {
        $admin = User::factory()->adminUtama()->create();
        $pengurus = User::factory()->pengurus()->create();
        $anggota = User::factory()->anggota()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('pengurus.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('anggota.dashboard'))->assertForbidden();

        $this->actingAs($pengurus)->get(route('pengurus.dashboard'))->assertOk();
        $this->actingAs($pengurus)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($pengurus)->get(route('anggota.dashboard'))->assertForbidden();

        $this->actingAs($anggota)->get(route('anggota.dashboard'))->assertOk();
        $this->actingAs($anggota)->get(route('pengurus.dashboard'))->assertForbidden();
        $this->actingAs($anggota)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_kebijakan_otorisasi_pembuatan_akun_dan_aturan_poin(): void
    {
        $admin = User::factory()->adminUtama()->create();
        $pengurus = User::factory()->pengurus()->create();
        $anggota = User::factory()->anggota()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('manage-pengurus'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-point-rules'));
        $this->assertTrue(Gate::forUser($admin)->allows('view-audit-logs'));

        $this->assertFalse(Gate::forUser($pengurus)->allows('manage-pengurus'));
        $this->assertFalse(Gate::forUser($pengurus)->allows('manage-point-rules'));
        $this->assertFalse(Gate::forUser($pengurus)->allows('view-audit-logs'));
        $this->assertTrue($pengurus->can('createMember', User::class));
        $this->assertFalse($pengurus->can('createPengurus', User::class));

        $this->assertFalse(Gate::forUser($anggota)->allows('manage-pengurus'));
        $this->assertFalse(Gate::forUser($anggota)->allows('manage-point-rules'));
        $this->assertFalse($anggota->can('createMember', User::class));
    }

    public function test_logout_dan_ubah_password(): void
    {
        $user = User::factory()->anggota()->create([
            'password' => Hash::make('PasswordLama1!'),
        ]);

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'PasswordLama1!',
                'password' => 'PasswordBaru2!',
                'password_confirmation' => 'PasswordBaru2!',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru2!', $user->fresh()->password));

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_initial_setup_seeder_idempotent(): void
    {
        $this->seed(InitialSetupSeeder::class);
        $this->seed(InitialSetupSeeder::class);

        $this->assertSame(1, User::where('role', UserRole::AdminUtama->value)->count());
        $this->assertSame(1, Period::where('is_active', true)->count());
        $this->assertSame(7, ActivityCategory::count());
        $this->assertSame(9, PointRule::count());
        $this->assertSame(6, Badge::count());
    }

    public function test_ledger_poin_dan_audit_log_bersifat_immutable(): void
    {
        $this->seed(InitialSetupSeeder::class);
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        $period = Period::current();
        $member = Member::factory()->ipnu()->create();

        $tx = PointTransaction::create([
            'member_id' => $member->id,
            'period_id' => $period->id,
            'transaction_type' => PointTransactionType::Adjustment,
            'points' => 10,
            'reason' => 'Pengujian immutability',
            'transacted_at' => now(),
            'created_by' => $admin->id,
        ]);

        $this->expectException(LogicException::class);
        $tx->update(['points' => 999]);
    }

    public function test_audit_log_tidak_dapat_dihapus(): void
    {
        $log = AuditLog::create([
            'action' => 'test.immutable',
            'description' => 'Uji immutability audit log',
        ]);

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
