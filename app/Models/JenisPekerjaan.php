<?php

namespace App\Models;

use Database\Factories\JenisPekerjaanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'jenis', 'satuan', 'nilai_borongan', 'keterangan'])]
class JenisPekerjaan extends Model
{
    /** @use HasFactory<JenisPekerjaanFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['nilai_borongan' => 'decimal:2'];
    }
}
