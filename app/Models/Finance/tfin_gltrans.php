<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tfin_gltrans extends Model
{
    use HasFactory;
    protected $table = 'tfin_gltrans';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
