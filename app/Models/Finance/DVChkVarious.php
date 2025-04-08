<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVChkVarious extends Model
{
    use HasFactory;

    protected $table = 'tDvChkVarious';
    protected $connection = 'tfinance';
    public $timestamps = false;
}
