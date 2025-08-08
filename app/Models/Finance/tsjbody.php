<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tSjBody extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tsjbody';

    public $timestamps = false;
}
