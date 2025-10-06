<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVPayData extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tDvPayData';

    protected $fillable = [
        'extracted',
        'dvnumber',
    ];

    public $timestamps = false;
}
