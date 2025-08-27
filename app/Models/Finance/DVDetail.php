<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVDetail extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tDvDetail';

    protected $fillable = [];

    public $timestamps = false;
}
