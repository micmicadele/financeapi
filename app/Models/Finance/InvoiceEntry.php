<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceEntry extends Model
{
    use HasFactory;
    protected $table = 'tinvoiceentry';
    protected $connection = 'tfinance';

    protected $fillable = [
        'dvnumber',
    ];

    public $timestamps = false;
}
