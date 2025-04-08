<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tExpand extends Model
{
    use HasFactory;
    protected $table = 'tExpand';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
