<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMPayMaster extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = "tSMPayMaster";

    public $timestamps = false;
}
