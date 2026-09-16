<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMInsuranceHist extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = "tSMInsuranceHist";

    public $timestamps = false;
}
