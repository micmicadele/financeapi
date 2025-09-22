<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PISAdvances extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tAdvances';
    public $timestamps = false;
    protected $fillable = [
        'empid',
        'advid',
        'advdesc',
        'refno',
        'advdue',
        'advamount',
        'advdate',
        'advBal',
        'done',
    ];
}
