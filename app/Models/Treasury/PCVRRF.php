<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PCVRRF extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tpcvrrf';
    protected $primaryKey = 'UniqueID';
    protected $fillable = [
        'brcode',
        'rrfnumber',
        'preparedby',
        'checkedby',
        'notedby',
    ];
    public $timestamps = false;
}
