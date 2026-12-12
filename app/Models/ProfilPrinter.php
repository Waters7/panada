<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kalibrasi printer blanko: geser X/Y (mm) dan skala. */
class ProfilPrinter extends Model
{
    protected $table = 'profil_printer';

    protected $guarded = [];

    protected $casts = ['offset_x_mm' => 'float', 'offset_y_mm' => 'float', 'skala' => 'float'];
}
