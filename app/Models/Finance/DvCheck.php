<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DvCheck extends Model
{
    use HasFactory;

    protected $table = 'tDvCheck';
    protected $connection = 'tfinance';
    public $timestamps = false;
}
