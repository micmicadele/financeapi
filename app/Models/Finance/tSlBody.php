<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tSlBody extends Model
{
    use HasFactory;
    protected $table = 'tSlBody';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
