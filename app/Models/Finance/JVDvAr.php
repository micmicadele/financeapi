<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JVDvAr extends Model
{
    use HasFactory;

    protected $table = 'tJvDvAr';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
