<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tSlHead extends Model
{
    use HasFactory;
    protected $table = 'tSlHead';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
