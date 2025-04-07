<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tCrjBody extends Model
{
    use HasFactory;
    protected $table = 'tcrjbody';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
