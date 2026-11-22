<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris = satu pengaturan situs. Akses lewat App\Support\Settings (ber-cache). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];
}
