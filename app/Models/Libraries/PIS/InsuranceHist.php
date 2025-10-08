<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsuranceHist extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = "tInsuranceHist";

    public $timestamps = false;
}
