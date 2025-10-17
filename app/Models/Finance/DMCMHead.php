<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DMCMHead extends Model
{
    use HasFactory;
    protected $table = 'tDmCmHead';
    protected $connection = 'tfinance';
    protected $primaryKey = 'dmcm_no';
    protected $fillable = [
        'dmcm_no',
        'BrCode',
        'PayCoBrCode',
        'TransDate',
        'FirstDueDate',
        'memoType',
        'name',
        'empid',
        'division',
        'department',
        'reference',
        'remarks',
        'sd',
        'AdvNumber',
        'signatories',
        'encodedby'
    ];
    public $timestamps = false;
}
