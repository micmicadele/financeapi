<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tJuansLife extends Model
{
    use HasFactory;
    protected $table = 'tJuansLife';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
