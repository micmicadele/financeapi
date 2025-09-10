<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVBodyDetail extends Model
{
    use HasFactory;


    protected $table = 'tDvBodyDetail';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
