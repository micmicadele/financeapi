<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class lbIAPSUsers extends Model
{
    use HasFactory;
    protected $table = 'lbIAPSUsers';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
