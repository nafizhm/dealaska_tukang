<?php

namespace Tests\Feature;

use App\Models\JenisPekerjaan;
use App\Models\Proyek;
use App\Models\Tukang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProyekTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_worker_can_work_on_multiple_projects_with_all_team_names_visible(): void
    {
        $this->actingAs(User::factory()->create());
        $job = JenisPekerjaan::factory()->create();
        $worker = Tukang::factory()->create(['name' => 'SUPRI']);
        $payload = [
            'tgl_mulai' => '2026-12-19',
            'jenis_pekerjaan_id' => $job->id,
            'tukang_id' => $worker->id,
            'nilai_proyek' => 8000000,
        ];

        $this->postJson('/proyek', $payload + ['tukang_lain' => 'ANDY'])->assertCreated();
        $this->postJson('/proyek', $payload + ['tukang_lain' => 'BANI/ANDY'])->assertCreated();

        $projects = Proyek::orderBy('id')->get();
        $this->assertCount(2, $projects);
        $this->assertSame('PRJ-20261219-'.str_pad((string) $projects[0]->id, 5, '0', STR_PAD_LEFT), $projects[0]->kode_proyek);
        $this->assertSame('PRJ-20261219-'.str_pad((string) $projects[1]->id, 5, '0', STR_PAD_LEFT), $projects[1]->kode_proyek);
        $this->assertSame($worker->id, $projects[0]->tukang_id);
        $this->assertSame($worker->id, $projects[1]->tukang_id);
        $this->get('/proyek')->assertOk()->assertSee('SUPRI/ANDY')->assertSee('SUPRI/BANI/ANDY');
        $this->get('/proyek?search='.$projects[0]->kode_proyek)->assertOk()->assertSee($projects[0]->kode_proyek);
        $this->get('/proyek/'.$projects[0]->id.'/detail')->assertOk()->assertSee('SUPRI/ANDY');
        $this->getJson('/proyek/'.$projects[1]->id)->assertOk()->assertJsonPath('tukang_lain', 'BANI/ANDY');
        $this->get('/progres?search=BANI')->assertRedirect('/proyek?search=BANI');
        $this->get('/proyek?search=BANI')->assertOk()->assertSee('value="BANI"', false);

        $projects[1]->update(['pengerjaan_persen' => 100]);
        $this->assertEquals(2, Proyek::aktif()->count());
        $this->assertEquals(0, Proyek::arsip()->count());
        $projects[1]->update(['pembayaran_persen' => 100]);
        $this->getJson('/proyek/arsip/data?search[value]=BANI')->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.tukang', 'SUPRI/BANI/ANDY');
        $this->getJson('/proyek/arsip/data?search[value]='.$projects[1]->kode_proyek)->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.kode_proyek', $projects[1]->kode_proyek);
    }

    public function test_guests_cannot_access_projects(): void
    {
        $this->get('/proyek')->assertRedirect('/login');
        $this->getJson('/proyek/arsip/data')->assertUnauthorized();
        $this->postJson('/proyek', [])->assertUnauthorized();
    }

    public function test_create_read_edit_delete_and_master_references(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $job = JenisPekerjaan::factory()->create(['nilai_borongan' => 100000]);
        $worker = Tukang::factory()->create();
        $payload = ['tgl_mulai' => '2026-12-23', 'jenis_pekerjaan_id' => $job->id, 'tukang_id' => $worker->id, 'nilai_proyek' => '250000.25'];
        $this->postJson('/proyek', $payload + ['pembayaran_persen' => 100])->assertCreated();
        $project = Proyek::firstOrFail();
        $projectCode = 'PRJ-20261223-'.str_pad((string) $project->id, 5, '0', STR_PAD_LEFT);
        $this->assertSame($projectCode, $project->kode_proyek);
        $this->assertEquals(0, $project->pembayaran_persen);
        $this->getJson('/proyek/'.$project->id)->assertOk()->assertJsonPath('nilai_proyek', '250000.25')->assertJsonPath('tgl_mulai', '2026-12-23');
        $this->get('/proyek')->assertOk()->assertSee($worker->name)->assertDontSee('id="project-archive"', false);
        $this->deleteJson('/tukang/'.$worker->id)->assertUnprocessable();
        $this->deleteJson('/jenis-pekerjaan/'.$job->id)->assertUnprocessable();
        $this->putJson('/proyek/'.$project->id, array_replace($payload, ['tgl_mulai' => '2026-12-24', 'nilai_proyek' => 300000]))->assertOk();
        $this->assertSame($projectCode, $project->fresh()->kode_proyek);
        $this->putJson('/proyek/'.$project->id, array_replace($payload, ['pengerjaan_persen' => 100]))->assertUnprocessable()->assertJsonValidationErrors('pengerjaan_persen');
        $this->putJson('/proyek/'.$project->id, array_replace($payload, ['pengerjaan_persen' => null]))->assertOk();
        $this->assertEquals(0, $project->fresh()->pengerjaan_persen);
        $this->assertEquals(0, $project->progressUpdates()->count());
        $this->postJson('/progres/'.$project->id, ['pengerjaan_persen' => 100])->assertCreated();
        $this->assertEquals(1, $project->progressUpdates()->count());
        $this->assertEquals(1, Proyek::aktif()->count());
        $this->putJson('/proyek/'.$project->id, array_replace($payload, ['nilai_proyek' => 300000, 'pembayaran_persen' => 100]))->assertOk();
        $this->assertEquals(0, Proyek::aktif()->count());
        $this->assertEquals(1, Proyek::arsip()->count());
        $this->getJson('/proyek/arsip/data?search[value]='.urlencode($worker->name))->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.nilai_proyek', '300000.00');
        $this->deleteJson('/proyek/'.$project->id)->assertOk();
        $this->assertDatabaseMissing('proyeks', ['id' => $project->id]);
    }

    public function test_archive_requires_payment_and_work_completion_and_can_be_reopened(): void
    {
        $this->actingAs(User::factory()->create());
        Proyek::factory()->create(['pembayaran_persen' => 100]);
        Proyek::factory()->create(['pengerjaan_persen' => 100]);
        Proyek::factory()->create(['pembayaran_persen' => 100, 'pengerjaan_persen' => 100]);
        $active = Proyek::factory()->create(['pembayaran_persen' => 99.99, 'pengerjaan_persen' => 99.99]);
        $this->assertEquals(3, Proyek::aktif()->count());
        $this->assertEquals(1, Proyek::arsip()->count());
        $this->getJson('/proyek/arsip/data?start=1&length=1')->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonCount(0, 'data');
        $this->get('/proyek/arsip')->assertOk()->assertSee('id="project-archive"', false);
        $this->putJson('/proyek/'.$active->id, ['tgl_mulai' => '2026-12-23', 'jenis_pekerjaan_id' => $active->jenis_pekerjaan_id, 'tukang_id' => $active->tukang_id, 'nilai_proyek' => 100, 'pembayaran_persen' => 100])->assertOk();
        $this->assertEquals(3, Proyek::aktif()->count());
        $active->update(['pengerjaan_persen' => 100]);
        $this->assertEquals(2, Proyek::arsip()->count());
        $this->putJson('/proyek/'.$active->id, ['tgl_mulai' => '2026-12-23', 'jenis_pekerjaan_id' => $active->jenis_pekerjaan_id, 'tukang_id' => $active->tukang_id, 'nilai_proyek' => 100, 'pembayaran_persen' => 50])->assertOk();
        $this->assertEquals(3, Proyek::aktif()->count());
    }

    public function test_invalid_dates_amounts_references_and_percentages_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/proyek', [])->assertUnprocessable()->assertJsonValidationErrors(['tgl_mulai', 'jenis_pekerjaan_id', 'tukang_id', 'nilai_proyek']);
        $project = Proyek::factory()->create();
        $this->putJson('/proyek/'.$project->id, ['tgl_mulai' => 'invalid', 'jenis_pekerjaan_id' => 999, 'tukang_id' => 999, 'nilai_proyek' => -1, 'pembayaran_persen' => 101, 'pengerjaan_persen' => -1])->assertUnprocessable()->assertJsonValidationErrors(['tgl_mulai', 'jenis_pekerjaan_id', 'tukang_id', 'nilai_proyek', 'pembayaran_persen', 'pengerjaan_persen']);
    }

    public function test_unit_projects_require_a_lot_belonging_to_the_selected_location(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([1, 2] as $id) {
            DB::table('lokasi_kavling')->insert(['id' => $id, 'nama_kavling' => 'Lokasi '.$id, 'nama_singkat' => 'L'.$id, 'alamat' => 'Alamat', 'urutan' => $id, 'header' => '', 'no_kwitansi' => '', 'no_bast' => '', 'no_ppjb' => '', 'reset_nomor' => 0]);
        }
        DB::table('kavling_peta')->insert([
            ['id' => 1, 'id_lokasi' => 1, 'kode_kavling' => 'A-01'],
            ['id' => 2, 'id_lokasi' => 2, 'kode_kavling' => 'B-01'],
        ]);
        $unitJob = JenisPekerjaan::factory()->create(['jenis' => 'unit']);
        $nonUnitJob = JenisPekerjaan::factory()->create(['jenis' => 'non_unit']);
        $worker = Tukang::factory()->create();
        $payload = ['tgl_mulai' => '2026-12-24', 'jenis_pekerjaan_id' => $unitJob->id, 'tukang_id' => $worker->id, 'nilai_proyek' => 200000];

        $this->postJson('/proyek', $payload)->assertUnprocessable()->assertJsonValidationErrors(['lokasi_id', 'kavling_id']);
        $this->postJson('/proyek', $payload + ['lokasi_id' => 1, 'kavling_id' => 2])->assertUnprocessable()->assertJsonValidationErrors('kavling_id');
        $this->postJson('/proyek', $payload + ['lokasi_id' => 999, 'kavling_id' => 999])->assertUnprocessable()->assertJsonValidationErrors(['lokasi_id', 'kavling_id']);
        $this->postJson('/proyek', $payload + ['lokasi_id' => 1, 'kavling_id' => 1])->assertCreated();
        $project = Proyek::firstOrFail();
        $this->getJson('/proyek/'.$project->id)->assertOk()->assertJsonPath('lokasi_id', 1)->assertJsonPath('kavling_id', 1);
        $this->get('/proyek')->assertOk()->assertSee('A-01');
        $this->putJson('/proyek/'.$project->id, $payload + ['lokasi_id' => 2, 'kavling_id' => 1])->assertUnprocessable()->assertJsonValidationErrors('kavling_id');
        $this->putJson('/proyek/'.$project->id, $payload + ['lokasi_id' => 2, 'kavling_id' => 2])->assertOk();
        $this->assertDatabaseHas('proyeks', ['id' => $project->id, 'lokasi_id' => 2, 'kavling_id' => 2]);

        $this->putJson('/proyek/'.$project->id, array_replace($payload, ['jenis_pekerjaan_id' => $nonUnitJob->id, 'lokasi_id' => 2, 'kavling_id' => 2]))->assertOk();
        $this->assertDatabaseHas('proyeks', ['id' => $project->id, 'lokasi_id' => null, 'kavling_id' => null]);
        $this->postJson('/proyek', array_replace($payload, ['jenis_pekerjaan_id' => $nonUnitJob->id]))->assertCreated();
    }
}
