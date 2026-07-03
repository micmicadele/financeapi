<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoAcct extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = "tHoAcct";
    protected $primaryKey = 'uid';

    protected $fillable = [
        'empid',
        'brcode',
        'brname',
        'remarks',
        'mainAccount',
        'program',
    ];

    protected $casts = [
        'brcode' => 'string',
        'brname' => 'string',
    ];

    public $timestamps = false;
}
