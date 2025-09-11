<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVBody extends Model
{
    use HasFactory;

    protected $table = 'tDVBody';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
