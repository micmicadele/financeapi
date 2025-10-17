<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanHist extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = "tLoanHist";

    public $timestamps = false;
}
