<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tCrjHead extends Model
{
    use HasFactory;

    protected $table = 'tcrjhead';

    protected $connection = 'tfinance';

    public $timestamps = false;
}
