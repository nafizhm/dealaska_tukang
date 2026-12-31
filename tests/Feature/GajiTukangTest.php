<?php

namespace Tests\Feature;

use App\Models\Tukang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class GajiTukangTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_weekly_recap_opens_as_inline_pdf(): void
    {
        Process::fake();
        $worker = Tukang::factory()->create(['name' => 'Tukang Rekap Uji', 'gaji_per_hari' => 100000]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson(route('gaji-tukang.store'), [
            'mulai' => '2026-12-21',
            'versi' => 0,
            'rows' => [['id' => $worker->id, 'hari' => ['M', '0.5', '', '', '', '', 'M'], 'tambahan_gaji' => 25000]],
        ])->assertOk();

        $this->get(route('gaji-tukang.index', ['minggu' => '2026-12-24']))
            ->assertOk()
            ->assertSee(route('gaji-tukang.recap', ['minggu' => '2026-12-21']), false);
        $this->get(route('gaji-tukang.recap', ['minggu' => '2026-12-24']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="rekap-gaji-tukang-20261221.pdf"')
            ->assertSee('%PDF-', false)
            ->assertSee('Tukang Rekap Uji', false)
            ->assertSee('Rp 100.000', false)
            ->assertSee('Rp 25.000', false)
            ->assertSee('Minggu', false)
            ->assertSee('Rp 275.000', false)
            ->assertSee('%%EOF', false);
        Process::assertNothingRan();

        $this->actingAs(User::factory()->create(['role' => 'mandor']))
            ->get(route('gaji-tukang.recap', ['minggu' => '2026-12-24']))
            ->assertForbidden();
    }

    public function test_only_daily_workers_are_listed_and_accepted_in_payroll(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $daily = Tukang::factory()->create(['name' => 'Tukang Harian Uji', 'gaji_per_hari' => 100000]);
        $this->postJson(route('tukang.store'), ['name' => 'Tukang Borongan Uji', 'jenis' => 'borongan'])->assertCreated();
        $contractor = Tukang::where('name', 'Tukang Borongan Uji')->sole();
        $this->getJson(route('tukang.show', $contractor))->assertOk()->assertJsonPath('jenis', 'borongan');
        $this->getJson(route('tukang.data', ['search' => ['value' => 'borongan']]))
            ->assertOk()
            ->assertJsonPath('data.0.jenis', 'borongan');

        $this->get(route('gaji-tukang.index'))->assertOk()->assertSee($daily->name)->assertDontSee($contractor->name);
        $this->postJson(route('gaji-tukang.store'), [
            'mulai' => '2026-12-21',
            'versi' => 0,
            'rows' => [['id' => $contractor->id, 'hari' => ['M', '', '', '', '', ''], 'tambahan_gaji' => 0]],
        ])->assertUnprocessable()->assertJsonValidationErrors('rows');
        $this->assertDatabaseCount('tukang_payroll_entries', 0);

        $this->putJson(route('tukang.update', $contractor), ['name' => $contractor->name, 'jenis' => 'harian', 'gaji_per_hari' => 100000])->assertOk();
        $this->get(route('gaji-tukang.index'))->assertOk()->assertSee($contractor->name);
    }

    public function test_weekly_payroll_uses_attendance_bonus_and_the_saved_daily_rate(): void
    {
        $worker = Tukang::factory()->create(['gaji_per_hari' => 100000]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = [
            'mulai' => '2026-12-21',
            'versi' => 0,
            'rows' => [['id' => $worker->id, 'hari' => ['M', 'r', '½', 'PL', '07:30', 'I'], 'tambahan_gaji' => 25000]],
        ];
        $this->get(route('gaji-tukang.index', ['minggu' => '2026-12-24']))
            ->assertOk()
            ->assertSee('data-start="2026-12-21"', false)
            ->assertSee('Rp 100.000');

        $this->postJson(route('gaji-tukang.store'), $data)->assertOk();
        $this->assertDatabaseHas('tukang_payroll_entries', ['tukang_id' => $worker->id, 'gaji_per_hari' => 100000, 'tambahan_gaji' => 25000]);
        $this->putJson(route('tukang.update', $worker), ['name' => $worker->name, 'status' => 'aktif', 'gaji_per_hari' => 150000])->assertOk();
        $this->postJson(route('gaji-tukang.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('versi');
        $this->postJson(route('gaji-tukang.store'), array_replace($data, ['versi' => 1]))->assertOk();
        $this->get(route('gaji-tukang.index', ['minggu' => '2026-12-21']))
            ->assertOk()
            ->assertSee('Rp 375.000')
            ->assertDontSee('Rp 150.000');
    }

    public function test_missing_rate_blocks_paid_attendance_and_mandor_cannot_access_payroll(): void
    {
        $worker = Tukang::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'mandor']));
        $this->get(route('gaji-tukang.index'))->assertForbidden();
        $this->postJson(route('gaji-tukang.store'), [])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson(route('gaji-tukang.store'), [
            'mulai' => '2026-12-21',
            'versi' => 0,
            'rows' => [['id' => $worker->id, 'hari' => ['M', '', '', '', '', ''], 'tambahan_gaji' => 0]],
        ])->assertUnprocessable()->assertJsonValidationErrors('rows');
        $this->assertDatabaseCount('tukang_payroll_weeks', 0);
    }
}
