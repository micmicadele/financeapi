<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PCVBody extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tpcvbody';

    public $timestamps = false;
}
