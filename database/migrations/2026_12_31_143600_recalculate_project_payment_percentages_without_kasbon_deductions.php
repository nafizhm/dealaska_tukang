<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->recalculatePercentages(false);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->recalculatePercentages(true);
    }

    private function recalculatePercentages(bool $applyLegacyDeductions): void
    {
        DB::table('proyeks')->select(['id', 'nilai_proyek'])->chunkById(100, function (Collection $projects) use ($applyLegacyDeductions): void {
            foreach ($projects as $project) {
                $total = 0;
                foreach (DB::table('proyek_payments')->where('proyek_id', $project->id)->get(['jumlah', 'potongan_kasbon']) as $payment) {
                    $total += $this->toCents((string) $payment->jumlah);
                    if ($applyLegacyDeductions) {
                        $total -= $this->toCents((string) ($payment->potongan_kasbon ?? '0.00'));
                    }
                }
                $value = $this->toCents((string) $project->nilai_proyek);
                $percentage = $value === 0 ? 0 : ($total >= $value ? 100 : min(99.99, round($total / $value * 100, 2)));
                DB::table('proyeks')->where('id', $project->id)->update(['pembayaran_persen' => $percentage]);
            }
        });
    }

    private function toCents(string $amount): int
    {
        $parts = explode('.', $amount, 2);

        return ((int) $parts[0] * 100) + (int) str_pad($parts[1] ?? '', 2, '0');
    }
};
