<?php

namespace App\Models;

use Database\Factories\ProyekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable(['tgl_mulai', 'jenis_pekerjaan_id', 'lokasi_id', 'kavling_id', 'tukang_id', 'tukang_lain', 'nilai_proyek', 'pembayaran_persen', 'pengerjaan_persen', 'retensi_persen', 'retensi_nominal'])]
class Proyek extends Model
{
    /** @use HasFactory<ProyekFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Proyek $project): void {
            $project->forceFill([
                'kode_proyek' => 'PRJ-'.$project->tgl_mulai->format('Ymd').'-'.str_pad((string) $project->id, 5, '0', STR_PAD_LEFT),
            ])->saveQuietly();
        });
    }

    protected function casts(): array
    {
        return ['tgl_mulai' => 'date:Y-m-d', 'nilai_proyek' => 'decimal:2', 'pembayaran_persen' => 'decimal:2', 'pengerjaan_persen' => 'decimal:2', 'retensi_persen' => 'decimal:2', 'retensi_nominal' => 'decimal:2'];
    }

    public function jenisPekerjaan(): BelongsTo
    {
        return $this->belongsTo(JenisPekerjaan::class);
    }

    public function tukang(): BelongsTo
    {
        return $this->belongsTo(Tukang::class);
    }

    public function displayTukangName(): string
    {
        return $this->tukang->name.($this->tukang_lain ? '/'.$this->tukang_lain : '');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class);
    }

    public function kavling(): BelongsTo
    {
        return $this->belongsTo(Kavling::class);
    }

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(ProyekProgress::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProyekPayment::class);
    }

    public function disbursementRequests(): HasMany
    {
        return $this->hasMany(ProyekDisbursementRequest::class)->where('jenis', 'pencairan');
    }

    public function kasbonRequests(): HasMany
    {
        return $this->hasMany(ProyekDisbursementRequest::class)->withAttributes(['jenis' => 'kasbon']);
    }

    /**
     * @param  iterable<ProyekPayment>|null  $payments
     * @return array{value: int, total: int, regular: int, kasbon: int, kasbon_deducted: int, kasbon_outstanding: int, net_payments: int, retention: int, retention_paid: int, retention_remaining: int, available: int, net_available: int, remaining: int}
     */
    public function paymentSummary(?iterable $payments = null): array
    {
        $value = ProyekPayment::toCents($this->nilai_proyek);
        $basisPoints = ProyekPayment::toCents($this->retensi_persen ?? '5.00');
        $retention = $this->retensi_nominal !== null
            ? ProyekPayment::toCents($this->retensi_nominal)
            : intdiv($value, 10000) * $basisPoints + intdiv(($value % 10000) * $basisPoints + 5000, 10000);
        $regular = 0;
        $kasbon = 0;
        $retentionPaid = 0;
        foreach ($payments ?? $this->payments()->get(['jenis', 'jumlah', 'potongan_kasbon']) as $payment) {
            $amount = ProyekPayment::toCents($payment->jumlah);
            if ($payment->jenis === 'retensi') {
                $retentionPaid += $amount;
            } elseif ($payment->jenis === 'kasbon') {
                $kasbon += $amount;
            } else {
                $regular += $amount;
            }
        }
        $outstanding = $kasbon;
        $total = $regular + $retentionPaid + $outstanding;
        $available = max(0, $value - $retention - $regular - $kasbon);

        return ['value' => $value, 'total' => $total, 'regular' => $regular, 'kasbon' => $kasbon, 'kasbon_deducted' => 0, 'kasbon_outstanding' => $outstanding, 'net_payments' => $regular + $retentionPaid, 'retention' => $retention, 'retention_paid' => $retentionPaid, 'retention_remaining' => max(0, $retention - $retentionPaid), 'available' => $available, 'net_available' => $available, 'remaining' => max(0, $value - $total)];
    }

    public function progressProposalRupiah(string $percentage, ?int $paidCents = null): int
    {
        $projectValueCents = ProyekPayment::toCents($this->nilai_proyek);
        $percentageBasisPoints = ProyekPayment::toCents($percentage);
        $progressValueCents = intdiv($projectValueCents, 10000) * $percentageBasisPoints
            + intdiv(($projectValueCents % 10000) * $percentageBasisPoints + 5000, 10000);
        $proposalCents = max(0, $progressValueCents - ($paidCents ?? $this->paymentSummary()['total']));

        return intdiv($proposalCents + 50, 100);
    }

    public function validatePaymentBalance(): void
    {
        $summary = $this->paymentSummary();
        if ($summary['regular'] + $summary['kasbon_outstanding'] > $summary['value'] - $summary['retention']) {
            throw ValidationException::withMessages(['jumlah' => 'Pembayaran dan saldo kasbon melebihi sisa proyek setelah retensi.']);
        }
        if ($summary['retention_paid'] > $summary['retention']) {
            throw ValidationException::withMessages(['jumlah' => 'Pencairan retensi melebihi nilai retensi proyek.']);
        }
    }

    public function syncPaymentPercentage(): void
    {
        $summary = $this->paymentSummary();
        $percentage = $summary['value'] === 0 ? 0 : ($summary['total'] >= $summary['value'] ? 100 : min(99.99, round($summary['total'] / $summary['value'] * 100, 2)));
        $this->update(['pembayaran_persen' => $percentage]);
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('pembayaran_persen', '<', 100)->orWhere('pengerjaan_persen', '<', 100);
        });
    }

    public function scopeArsip(Builder $query): void
    {
        $query->where('pembayaran_persen', '>=', 100)->where('pengerjaan_persen', '>=', 100);
    }
}
