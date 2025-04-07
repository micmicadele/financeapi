<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckBook extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "tChckBook";
    public $primaryKey = "UID";
}
