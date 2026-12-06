<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\InitialSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndAuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialSetupSeeder::class);
    }

    public function test_admin_utama_dapat_melihat_laporan_dan_mengekspor_pdf_serta_excel(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();
        Member::factory()->ipnu()->create(['full_name' => 'Ahmad Laporan']);
        Member::factory()->ippnu()->create(['full_name' => 'Fatimah Laporan']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['report_type' => 'members']))
            ->assertOk()
            ->assertSee('Ahmad Laporan')
            ->assertSee('Fatimah Laporan');

        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export-pdf', ['report_type' => 'members']));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $excelResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export-excel', ['report_type' => 'members']));

        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('Content-Type')
        );
    }

    public function test_pengurus_dapat_melihat_laporan_operasional_tetapi_dilarang_ekspor_audit_log_dan_pengaturan(): void
    {
        $pengurus = User::factory()->pengurus()->create();

        $this->actingAs($pengurus)->get(route('pengurus.reports.index'))->assertOk();
        $this->actingAs($pengurus)->get(route('admin.reports.export-pdf'))->assertForbidden();
        $this->actingAs($pengurus)->get(route('admin.reports.export-excel'))->assertForbidden();
        $this->actingAs($pengurus)->get(route('admin.audit-logs.index'))->assertForbidden();
        $this->actingAs($pengurus)->get(route('admin.settings.index'))->assertForbidden();
    }

    public function test_admin_utama_dapat_melihat_audit_log_dan_memperbarui_pengaturan(): void
    {
        $admin = User::where('role', UserRole::AdminUtama->value)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'settings' => [
                    'qr_default_expiry_minutes' => '45',
                ],
            ])
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('settings.updated');
    }
}
