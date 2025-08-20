<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IAPSUser extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "lbIAPSUsers";
    public $timestamps = false;
}
