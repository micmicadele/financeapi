<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TFINGeneralLedger extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tfin_gl';

    public $timestamps = false;

}
