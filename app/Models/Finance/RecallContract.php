<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecallContract extends Model
{
    use HasFactory;

    use HasFactory;
    protected $table = 'fin_tbl_RecallContract';
    protected $connection = 'sqlsrv';
    public $fillable = [
        'BrCode',
        'RecallDate',
        'ContNumber',

    ];

    public $timestamps = false;
}
