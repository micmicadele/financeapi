<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVPayDataBonus extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tDvPayDataBonus';

    protected $fillable = [
        'extracted',
        'dvnumber',
    ];

    public $timestamps = false;
}
