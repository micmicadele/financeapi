<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PISAdvancesHist extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tAdvancesHist';
    public $timestamps = false;
    protected $fillable = [
        'empid',
        'AdvId',
        'descript',
        'advdue',
        'pmonth',
        'pyear',
        'advbal',
        'advdate',
        'RefNumber',
        'RefDate',
        'RefName',
        'Remarks',
    ];
}
