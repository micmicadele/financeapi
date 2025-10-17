<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVUtilitySignatories extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'lbDvUtilitySign';

    public $timestamps = false;
}
