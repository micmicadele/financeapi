<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tgathered_or extends Model
{
    use HasFactory;
    protected $table = 'tgathered_or';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
