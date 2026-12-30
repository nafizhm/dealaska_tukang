<?php

namespace Tests\Feature;

use App\Models\JenisPekerjaan;
use App\Models\Proyek;
use App\Models\ProyekPayment;
use App\Models\Tukang;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_list_can_be_filtered_and_weekly_plan_does_not_change_payments(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $job = JenisPekerjaan::factory()->create(['name' => 'Relief']);
        $otherJob = JenisPekerjaan::factory()->create(['name' => 'Atap']);
        $project = Proyek::factory()->create([
            'jenis_pekerjaan_id' => $job->id,
            'tukang_id' => Tukang::factory()->create(['name' => 'HADAD'])->id,
            'tukang_lain' => 'WANTO',
            'nilai_proyek' => '2000000.00',
        ]);
        $otherProject = Proyek::factory()->create(['jenis_pekerjaan_id' => $otherJob->id]);
        ProyekPayment::factory()->for($project)->create([
            'tanggal' => '2026-12-19',
            'jenis' => 'pembayaran',
            'jumlah' => '450000.00',
            'keterangan' => 'Ambil pertama',
        ]);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee(route('dashboard.projects'), false)
            ->assertDontSee('id="dashboard-projects"', false);

        $this->get(route('dashboard.projects', ['jenis_pekerjaan_id' => $job->id, 'tukang' => 'WANTO']))
            ->assertOk()
            ->assertSee('HADAD/WANTO')
            ->assertSee('Rp 1.550.000')
            ->assertSee('Ambil pertama')
            ->assertSee('1 proyek ditampilkan')
            ->assertSee('Jumlah 1 proyek')
            ->assertSee('Rp 2.000.000')
            ->assertSee('Rp 450.000')
            ->assertDontSee('Atap</small>', false);

        $this->post(route('dashboard.project-plan.store', $project), [
            'mulai' => '2026-12-21',
            'jumlah' => 300000,
            'filter_jenis_pekerjaan_id' => $job->id,
            'filter_tukang' => 'WANTO',
        ])->assertRedirect(route('dashboard.projects', ['jenis_pekerjaan_id' => $job->id, 'tukang' => 'WANTO']).'#dashboard-projects');

        $this->assertDatabaseHas('proyek_weekly_pay_plans', ['proyek_id' => $project->id, 'mulai' => '2026-12-21', 'jumlah' => 300000]);
        $this->assertDatabaseCount('proyek_payments', 1);
        $this->get(route('dashboard'))->assertOk()->assertSee('Rp 300.000');
        $this->get(route('dashboard.projects', ['rencana' => 1]))->assertOk()
            ->assertSee('HADAD/WANTO')
            ->assertSee('value="300000"', false)
            ->assertSee('name="jumlah_disetujui" value="300000"', false)
            ->assertSee('Jumlah 1 proyek');

        $this->postJson(route('dashboard.project-approval.store', $otherProject), [
            'mulai' => '2026-12-21', 'jumlah_disetujui' => 100000,
        ])->assertUnprocessable()->assertJsonValidationErrors('jumlah_disetujui');

        $this->post(route('dashboard.project-plan.store', $project), ['mulai' => '2026-12-21', 'jumlah' => 200000])->assertRedirect();
        $this->assertDatabaseCount('proyek_weekly_pay_plans', 1);
        $this->assertDatabaseHas('proyek_weekly_pay_plans', ['proyek_id' => $project->id, 'jumlah' => 200000]);
        $this->post(route('dashboard.project-approval.store', $project), [
            'mulai' => '2026-12-21', 'jumlah_disetujui' => 150000, 'filter_rencana' => 1,
        ])->assertRedirect(route('dashboard.projects', ['rencana' => 1]).'#dashboard-projects');
        $this->assertDatabaseHas('proyek_weekly_pay_plans', ['proyek_id' => $project->id, 'jumlah' => 200000, 'jumlah_disetujui' => 150000]);
        $this->get(route('dashboard.projects', ['rencana' => 1]))->assertOk()
            ->assertSee('name="jumlah_disetujui" value="150000"', false)
            ->assertSee('Rp 150.000');
        $this->assertDatabaseCount('proyek_payments', 1);
        $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00:00'));
        $this->get(route('dashboard.projects'))->assertOk()->assertSee('value="0"', false);

        $this->postJson(route('dashboard.project-plan.store', $project), ['mulai' => '2026-12-14', 'jumlah' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('mulai');
        $this->actingAs(User::factory()->create(['role' => 'mandor']))
            ->post(route('dashboard.project-plan.store', $project), ['mulai' => '2026-12-21', 'jumlah' => 1])
            ->assertForbidden();
        $this->post(route('dashboard.project-approval.store', $project), ['mulai' => '2026-12-28', 'jumlah_disetujui' => 1])->assertForbidden();
        $this->get(route('dashboard.projects'))->assertForbidden();
    }

    public function test_dashboard_uses_open_project_balances_and_saved_weekly_payroll(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $contractor = Tukang::factory()->create(['jenis' => 'borongan']);
        $open = Proyek::factory()->for($contractor)->create(['nilai_proyek' => '200000.00', 'pengerjaan_persen' => 60, 'retensi_persen' => 5]);
        $completed = Proyek::factory()->for($contractor)->create(['nilai_proyek' => '500000.00', 'pengerjaan_persen' => 100, 'retensi_persen' => 5]);
        ProyekPayment::factory()->for($open)->create(['jenis' => 'kasbon', 'jumlah' => '25000.00', 'tanggal' => '2026-12-19']);
        ProyekPayment::factory()->for($open)->create(['jenis' => 'pembayaran', 'jumlah' => '75000.00', 'potongan_kasbon' => '25000.00', 'tanggal' => '2026-12-26']);
        ProyekPayment::factory()->for($completed)->create(['jenis' => 'retensi', 'jumlah' => '5000.00', 'tanggal' => '2026-12-25']);
        $worker = Tukang::factory()->create(['jenis' => 'harian', 'gaji_per_hari' => 100000]);
        Tukang::factory()->create(['jenis' => 'harian', 'status' => 'non_aktif']);
        $this->postJson(route('gaji-tukang.store'), [
            'mulai' => '2026-12-21',
            'versi' => 0,
            'rows' => [['id' => $worker->id, 'hari' => ['M', '0.5', 'PL', '', '', ''], 'tambahan_gaji' => 10000]],
        ])->assertOk();

        $this->get(route('dashboard'))->assertOk()->assertViewHas('statistics', [
            'projects' => 2,
            'in_progress' => 1,
            'contract_value' => 20000000,
            'contract_paid' => 7500000,
            'contract_remaining' => 12500000,
            'retention_remaining' => 3000000,
            'daily_workers' => 1,
            'daily_wages' => 16000000,
            'weekly_contracts' => 5000000,
            'weekly_plans' => 0,
            'weekly_total' => 21000000,
        ])->assertSee('Rp 210.000');
    }
}
