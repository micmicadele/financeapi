<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegAtcs extends Model
{
    use HasFactory;
    protected $connection = "tfinance";
    protected $table = "reg_atcs";
}
