<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tOP_Modified extends Model
{
    use HasFactory;
    protected $table = 'tOP_Modified';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
