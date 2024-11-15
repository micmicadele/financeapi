<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FINOrSource extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'fin_tbl_orsource';

    public $timestamps = false;

}
