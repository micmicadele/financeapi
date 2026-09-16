<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayMaster extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = "tPayMaster";

    public $timestamps = false;
}
