<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tTrivplan extends Model
{
    use HasFactory;
    protected $table = 'tTrivplan';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
