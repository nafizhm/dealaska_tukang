<?php

namespace App\Models;

use Database\Factories\ProyekPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proyek_id', 'user_id', 'tanggal', 'jenis', 'jumlah', 'potongan_kasbon', 'keterangan', 'bukti_path'])]
class ProyekPayment extends Model
{
    /** @use HasFactory<ProyekPaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'jumlah' => 'decimal:2', 'potongan_kasbon' => 'decimal:2'];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashAmountCents(): int
    {
        return self::toCents($this->jumlah) - self::toCents($this->potongan_kasbon ?? '0.00');
    }

    public static function toCents(string $amount): int
    {
        $parts = explode('.', $amount, 2);

        return ((int) $parts[0] * 100) + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    public static function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
