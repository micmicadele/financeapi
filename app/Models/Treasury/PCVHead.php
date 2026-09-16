<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PCVHead extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $primaryKey = 'pcvnum';
    protected $table = 'tpcvhead';
    protected $fillable = [
        'pcvnum',
        'pcvdate',
        'pcvamount',
        'particular',
        'brcode',
        'payee',
        'paytin',
        'adduser',
        'edituser',
        'preparedby',
        'checkedby',
        'auditedby',
        'approvedby',
        'rfvnum',
        'rrfnum',
        'cfpnum',
        'vatable',
        'cancelled',
        'posted',
        'printed',
        'project_code',
    ];
    public $timestamps = false;
}
