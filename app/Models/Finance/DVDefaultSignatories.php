<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVDefaultSignatories extends Model
{
    use HasFactory;
    protected $table = 'tDvDefaultSign';
    protected $connection = 'tfinance';
    protected $primaryKey = 'brcode';

    protected $fillable = [
        'brcode',
        "preparedby",
        "checkedby",
        "auditedby",
        "recommendapp",
        "approvedby"
    ];

    public $timestamps = false;
}
