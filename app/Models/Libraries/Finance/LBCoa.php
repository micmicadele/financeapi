<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBCoa extends Model
{
    use HasFactory;
    protected $table = "lbCoA";
    // protected $primaryKey = 'acctcode';
    protected $connection = 'sqlsrv';

    public $timestamps = false;

    protected $casts = ['acctcode' => 'string'];
}
