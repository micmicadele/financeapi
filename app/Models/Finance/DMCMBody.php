<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DMCMBody extends Model
{
    use HasFactory;
    protected $table = 'tDmCmBody';
    protected $connection = 'tfinance';
    public $timestamps = false;
}
