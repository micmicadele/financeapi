<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PCVRRF extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tpcvrrf';
    protected $primaryKey = 'UniqueID';
    public $timestamps = false;
}
