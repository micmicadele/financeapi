<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PCVHead extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tpcvhead';

    public $timestamps = false;
}
