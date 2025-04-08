<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tAtNeed extends Model
{
    use HasFactory;
    protected $table = 'tAtNeed';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
