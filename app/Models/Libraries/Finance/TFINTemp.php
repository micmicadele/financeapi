<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TFINTemp extends Model
{
    use HasFactory;

    protected $table = 'tfin_gl_temp';

    protected $connection = 'tfinance';
}
