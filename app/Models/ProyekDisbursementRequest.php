<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proyek_id', 'user_id', 'jenis', 'tanggal', 'jumlah', 'status', 'jumlah_disetujui', 'catatan', 'reviewed_by', 'reviewed_at'])]
class ProyekDisbursementRequest extends Model
{
    protected function casts(): array
    {
        return ['jumlah' => 'decimal:2', 'jumlah_disetujui' => 'decimal:2'];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
