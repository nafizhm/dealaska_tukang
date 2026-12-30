<?php

namespace App\Models;

use Database\Factories\ProyekProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proyek_id', 'user_id', 'pengerjaan_persen', 'photos'])]
class ProyekProgress extends Model
{
    /** @use HasFactory<ProyekProgressFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['pengerjaan_persen' => 'decimal:2', 'photos' => 'array'];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
