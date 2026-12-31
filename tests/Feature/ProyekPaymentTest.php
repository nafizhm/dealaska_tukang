<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\ProyekPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProyekPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_share_creates_two_private_pdf_snapshots_with_expiring_guest_links(): void
    {
        Storage::fake('local');
        Process::fake();
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        $project->tukang->update(['phone' => '082221992911']);
        $payment = ProyekPayment::factory()->for($project)->create([
            'tanggal' => '2027-01-02', 'jenis' => 'pembayaran', 'jumlah' => '75000.00',
        ]);
        $shareUrl = route('payments.share', [$project, $payment]);
        $this->actingAs(User::factory()->create(['role' => 'mandor']))->postJson($shareUrl)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson(route('payments.share', [Proyek::factory()->create(), $payment]))->assertNotFound();
        $result = $this->postJson($shareUrl, ['week' => '2027-01-02'])->assertOk()
            ->assertJsonStructure(['receipt_url', 'recap_url', 'whatsapp_url'])->json();
        $this->assertCount(2, Storage::disk('local')->allFiles('payment-shares'));
        $this->assertSame('/6282221992911', parse_url($result['whatsapp_url'], PHP_URL_PATH));
        parse_str(parse_url($result['whatsapp_url'], PHP_URL_QUERY), $query);
        $this->assertStringContainsString($result['receipt_url'], $query['text']);
        $this->assertStringContainsString($result['recap_url'], $query['text']);
        $payment->update(['jumlah' => '100000.00']);
        auth()->forgetGuards();
        foreach (['receipt_url', 'recap_url'] as $key) {
            $response = $this->get($result[$key])->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringContainsString('Rp 75.000,00', $response->streamedContent());
            $this->assertStringContainsString('Rp 125.000,00', $response->streamedContent());
            $this->get(explode('?', $result[$key])[0])->assertForbidden();
            $this->get($result[$key].'tampered')->assertForbidden();
        }
        $this->travel(8)->days();
        $this->get($result['receipt_url'])->assertForbidden();
        $this->get($result['recap_url'])->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_share_requires_a_valid_worker_phone_before_creating_any_files(): void
    {
        Storage::fake('local');
        $payment = ProyekPayment::factory()->create();
        $payment->proyek->tukang->update(['phone' => null]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->postJson(route('payments.share', [$payment->proyek, $payment]))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertSame([], Storage::disk('local')->allFiles('payment-shares'));
    }

    public function test_receipt_preview_and_pdf_show_only_the_selected_transaction(): void
    {
        Process::fake();
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        $payment = ProyekPayment::factory()->for($project)->create([
            'jenis' => 'pembayaran', 'jumlah' => '75000.00', 'keterangan' => 'Pembayaran pilihan',
        ]);
        ProyekPayment::factory()->for($project)->create([
            'jenis' => 'kasbon', 'jumlah' => '25000.00', 'keterangan' => 'Catatan kasbon terpisah',
        ]);
        $otherProject = Proyek::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('proyek.detail', $project))->assertOk()
            ->assertSee('id="receipt-modal"', false)
            ->assertSee('data-receipt-preview="'.route('payments.receipt', [$project, $payment]).'"', false)
            ->assertSee('id="receipt-share"', false);
        foreach (['payments.receipt', 'payments.receipt.pdf'] as $routeName) {
            $response = $this->get(route($routeName, [$project, $payment]))->assertOk()
                ->assertSee('Pembayaran pilihan', false)
                ->assertSee('Rp 75.000,00', false)
                ->assertSee('Rp 100.000,00', false)
                ->assertDontSee('Catatan kasbon terpisah', false);
            if ($routeName === 'payments.receipt.pdf') {
                $response->assertHeader('Content-Type', 'application/pdf')
                    ->assertHeader('Content-Disposition', 'attachment; filename="kwitansi-'.$payment->id.'.pdf"')
                    ->assertSee('%PDF-', false);
            }
            $this->get(route($routeName, [$otherProject, $payment]))->assertNotFound();
        }
        Process::assertNothingRan();
        $this->actingAs(User::factory()->create(['role' => 'mandor']));
        $this->get(route('payments.receipt', [$project, $payment]))->assertForbidden();
        $this->get(route('payments.receipt.pdf', [$project, $payment]))->assertForbidden();
    }

    public function test_kasbon_and_payments_remain_independent_when_saved_edited_and_deleted(): void
    {
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $attributes = ['proyek_id' => $project->id, 'tanggal' => '2026-12-26'];
        $this->postJson(route('payments.store'), $attributes + ['jenis' => 'kasbon', 'jumlah' => '25000.00'])->assertCreated();
        $response = $this->postJson(route('payments.store'), $attributes + ['jenis' => 'pembayaran', 'jumlah' => '75000.00'])->assertCreated();
        $payment = ProyekPayment::findOrFail($response->json('id'));
        $this->assertSame('0.00', $payment->potongan_kasbon);
        $this->assertSame(7500000, $payment->cashAmountCents());
        $this->assertSame(10000000, $project->paymentSummary()['remaining']);
        $this->assertEquals(50, $project->fresh()->pembayaran_persen);

        $this->putJson(route('payments.update', $payment), $attributes + ['jenis' => 'pembayaran', 'jumlah' => '100000.00'])->assertOk();
        $this->assertSame(10000000, $payment->fresh()->cashAmountCents());
        $this->assertSame(7500000, $project->paymentSummary()['remaining']);
        $this->assertEquals(62.5, $project->fresh()->pembayaran_persen);

        $this->postJson(route('payments.store'), $attributes + ['jenis' => 'pembayaran', 'jumlah' => '65000.01'])->assertUnprocessable();
        $this->assertDatabaseCount('proyek_payments', 2);
        $this->deleteJson(route('payments.destroy', $payment))->assertOk();
        $this->assertSame(17500000, $project->paymentSummary()['remaining']);
        $this->assertEquals(12.5, $project->fresh()->pembayaran_persen);
    }

    public function test_percentage_migration_recounts_legacy_payments_without_changing_their_amounts(): void
    {
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00', 'pembayaran_persen' => 37.5]);
        ProyekPayment::factory()->for($project)->create(['jenis' => 'kasbon', 'jumlah' => '25000.00']);
        $payment = ProyekPayment::factory()->for($project)->create(['jenis' => 'pembayaran', 'jumlah' => '75000.00', 'potongan_kasbon' => '25000.00']);
        $migration = require database_path('migrations/2026_12_31_143600_recalculate_project_payment_percentages_without_kasbon_deductions.php');
        $migration->up();
        $this->assertEquals(50, $project->fresh()->pembayaran_persen);
        $this->assertSame('75000.00', $payment->fresh()->jumlah);
        $this->assertSame('25000.00', $payment->fresh()->potongan_kasbon);
        $this->assertSame(10000000, $project->paymentSummary()['total']);
        $migration->down();
        $this->assertEquals(37.5, $project->fresh()->pembayaran_persen);
    }

    public function test_project_can_use_an_exact_retention_amount_for_imported_contracts(): void
    {
        $project = Proyek::factory()->create([
            'nilai_proyek' => '8340000.00',
            'retensi_nominal' => '100000.00',
        ]);
        $project->payments()->create([
            'tanggal' => '2026-12-26',
            'jenis' => 'pembayaran',
            'jumlah' => '8240000.00',
        ]);

        $summary = $project->paymentSummary();

        $this->assertSame(10000000, $summary['retention']);
        $this->assertSame(10000000, $summary['retention_remaining']);
        $this->assertSame(0, $summary['available']);
        $project->validatePaymentBalance();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('proyek.detail', $project))
            ->assertOk()
            ->assertSee('Retensi belum dicairkan')
            ->assertSee('Rp 100.000,00');
    }

    public function test_admin_can_store_view_and_replace_a_private_kasbon_proof(): void
    {
        Storage::fake('local');
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        $admin = User::factory()->create(['role' => 'admin']);
        $attributes = ['proyek_id' => $project->id, 'jenis' => 'kasbon', 'tanggal' => '2026-12-24', 'jumlah' => '25000.00'];

        $this->actingAs($admin)->post(route('payments.store'), $attributes + [
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('kasbon.index', ['proyek' => $project->id]));

        $payment = ProyekPayment::sole();
        $proof = $payment->bukti_path;
        Storage::disk('local')->assertExists($proof);
        $this->get(route('kasbon.index'))->assertOk()->assertSee('Tambah kasbon')->assertSee('Lihat bukti');
        $this->get(route('kasbon.proof', $payment))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs(User::factory()->create(['role' => 'mandor']))->get(route('kasbon.proof', $payment))->assertForbidden();
        $this->actingAs($admin)->put(route('payments.update', $payment), $attributes + [
            'bukti' => UploadedFile::fake()->image('pengganti.png'),
        ])->assertRedirect();
        Storage::disk('local')->assertMissing($proof);
        $replacement = $payment->fresh()->bukti_path;
        Storage::disk('local')->assertExists($replacement);

        $this->delete(route('payments.destroy', $payment))->assertRedirect();
        Storage::disk('local')->assertMissing($replacement);
    }

    public function test_project_detail_renders_the_payment_schedule(): void
    {
        $project = Proyek::factory()->create();
        $payment = ProyekPayment::factory()->for($project)->create([
            'jenis' => 'pembayaran',
            'jumlah' => '75000.00',
            'potongan_kasbon' => '25000.00',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('proyek.detail', $project))
            ->assertOk()
            ->assertSee('Rincian pembayaran')
            ->assertSee('Lihat PDF')
            ->assertSee('Rp 75.000,00')
            ->assertDontSee('Potong kasbon')
            ->assertDontSee('Minggu pembayaran (Sabtu)')
            ->assertSee('id="payment-schedule"', false)
            ->assertSee('"jumlah":"75000.00"', false)
            ->assertSee(route('payments.receipt', [$project, $payment]), false)
            ->assertSee(route('proyek.detail', [$project, 'edit' => $payment->id]), false);
    }

    public function test_recap_shows_independent_payments_and_kasbon_in_the_project_totals(): void
    {
        Process::fake();
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        ProyekPayment::factory()->for($project)->create([
            'jenis' => 'kasbon',
            'tanggal' => '2026-12-19',
            'jumlah' => '25000.00',
            'potongan_kasbon' => '0.00',
        ]);
        ProyekPayment::factory()->for($project)->create([
            'jenis' => 'pembayaran',
            'tanggal' => '2026-12-26',
            'jumlah' => '75000.00',
            'potongan_kasbon' => '25000.00',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('payments.recap', ['proyek' => $project, 'week' => '2026-12-26']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="rekap-pembayaran-proyek-'.$project->id.'.pdf"')
            ->assertSee('%PDF-', false)
            ->assertSee('Rp 200.000,00', false)
            ->assertSee('Rp 75.000,00', false)
            ->assertSee('Rp 100.000,00', false)
            ->assertSee('Ambil minggu ini', false)
            ->assertSee('Rp 75.000,00', false)
            ->assertSee('%%EOF', false);
        Process::assertNothingRan();
    }

    public function test_print_sends_only_the_selected_projects_payment_to_the_configured_port(): void
    {
        Process::fake();
        config(['services.receipt_printer.port' => 'COM5']);
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        $otherProject = Proyek::factory()->create();
        ProyekPayment::factory()->for($project)->create([
            'jenis' => 'kasbon',
            'jumlah' => '25000.00',
            'potongan_kasbon' => '0.00',
        ]);
        $payment = ProyekPayment::factory()->for($project)->create([
            'jenis' => 'pembayaran',
            'jumlah' => '75000.00',
            'potongan_kasbon' => '25000.00',
        ]);
        $printUrl = route('payments.print', [$project, $payment]);

        $this->actingAs(User::factory()->create(['role' => 'mandor']))->post($printUrl)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('payments.print', [$otherProject, $payment]))->assertNotFound();
        Process::assertNothingRan();

        $this->post($printUrl)->assertRedirect(route('proyek.detail', $project))->assertSessionHas('status');

        Process::assertRanTimes(function (PendingProcess $process) use ($payment): bool {
            $receipt = base64_decode($process->environment['DEALASKA_RECEIPT_BYTES']);

            return $process->environment['DEALASKA_RECEIPT_PORT'] === 'COM5'
                && str_starts_with($receipt, "\x1b@")
                && str_contains($receipt, "Transaksi #{$payment->id}\r\n")
                && str_contains($receipt, "Diterima: Rp 75.000,00\r\n")
                && str_contains($receipt, "Nilai proyek: Rp 200.000,00\r\n")
                && str_contains($receipt, "Sudah diambil: Rp 100.000,00\r\n")
                && str_contains($receipt, "Sisa proyek: Rp 100.000,00\r\n");
        }, 1);
    }

    public function test_print_failure_returns_to_project_detail_with_a_printer_error(): void
    {
        Process::fake(fn () => Process::result(exitCode: 1));
        config(['services.receipt_printer.port' => 'COM5']);
        $payment = ProyekPayment::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('payments.print', [$payment->proyek, $payment]))
            ->assertRedirect(route('proyek.detail', $payment->proyek))
            ->assertSessionHasErrors('printer');
    }

    public function test_kasbon_only_enters_the_ledger_after_admin_approval(): void
    {
        $project = Proyek::factory()->create(['nilai_proyek' => '200000.00']);
        $this->actingAs(User::factory()->create(['role' => 'user']));
        $this->post(route('kasbon.request', $project), [
            'tanggal' => '2026-12-24',
            'jumlah' => '25000.00',
            'catatan' => 'Kasbon pekerja',
        ])->assertRedirect(route('proyek.detail', $project));

        $submission = $project->kasbonRequests()->sole();
        $reviewUrl = route('kasbon.review', [$project, $submission]);
        $this->get(route('proyek.detail', $project))->assertOk()->assertSee('Menunggu persetujuan');
        $this->patchJson($reviewUrl, ['status' => 'disetujui'])->assertForbidden();
        $this->assertDatabaseCount('proyek_payments', 0);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->patch($reviewUrl, ['status' => 'disetujui'])->assertRedirect(route('proyek.detail', $project));
        $this->get(route('proyek.detail', $project))
            ->assertOk()
            ->assertDontSee('kasbon-requests-heading')
            ->assertSee('Kasbon pekerja');
        $this->assertDatabaseHas('proyek_payments', ['proyek_id' => $project->id, 'jenis' => 'kasbon', 'jumlah' => 25000]);
        $this->assertEquals(12.5, $project->fresh()->pembayaran_persen);
        $this->patchJson($reviewUrl, ['status' => 'disetujui'])->assertUnprocessable();
        $this->assertDatabaseCount('proyek_payments', 1);
    }

    public function test_progress_form_returns_to_project_detail_and_reopens_on_validation_error(): void
    {
        $project = Proyek::factory()->create(['pengerjaan_persen' => 25]);
        $detailUrl = route('proyek.detail', $project);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->from($detailUrl)->post(route('progress.store', $project), [
            'from_project_detail' => '1',
            'pengerjaan_persen' => 10,
        ])->assertRedirect($detailUrl)->assertSessionHasErrors('pengerjaan_persen');

        $response = $this->get($detailUrl)->assertOk();
        $this->assertMatchesRegularExpression('/id="progress-entry-modal"[^>]*\bdata-reopen\b/', $response->getContent());
        $this->post(route('progress.store', $project), [
            'from_project_detail' => '1',
            'pengerjaan_persen' => 40,
        ])->assertRedirect($detailUrl);
        $this->assertEquals(40, $project->fresh()->pengerjaan_persen);
    }
}
