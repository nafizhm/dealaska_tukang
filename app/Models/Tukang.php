<?php

namespace App\Models;

use Database\Factories\TukangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'phone', 'no_rek_dana', 'address', 'status', 'gaji_per_hari', 'jenis'])]
class Tukang extends Model
{
    /** @use HasFactory<TukangFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['gaji_per_hari' => 'integer'];
    }

    /** @param list<string> $days */
    public static function attendanceHalfDays(array $days): int
    {
        $halfDays = 0;
        foreach ($days as $day) {
            $halfDays += match (true) {
                $day === '0.5', $day === '½' => 1,
                in_array($day, ['M', 'H', 'R'], true), str_contains($day, ':') => 2,
                default => 0,
            };
        }

        return $halfDays;
    }

    /** @param list<string> $days */
    public static function weeklyWageCents(array $days, int $dailyRate, int $bonus): int
    {
        return self::attendanceHalfDays($days) * $dailyRate * 50 + $bonus * 100;
    }
}
