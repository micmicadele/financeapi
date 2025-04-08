<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class lbBranchLotArea extends Model
{
    use HasFactory;
    protected $table = 'lbbranchlotarea';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
