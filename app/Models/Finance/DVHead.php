<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVHead extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tDVHead';

    protected $fillable = [
        'dateprinted',
    ];

    public $timestamps = false;
}
