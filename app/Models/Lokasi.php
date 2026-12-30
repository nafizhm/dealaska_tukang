<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lokasi extends Model
{
    protected $table = 'lokasi_kavling';

    public $timestamps = false;

    public function kavlings(): HasMany
    {
        return $this->hasMany(Kavling::class, 'id_lokasi');
    }
}
