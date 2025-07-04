<?php

namespace App\Models\Finance\Gardens;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoOrNumber extends Model
{
    use HasFactory;
    protected $connection = 'HO_IARS';
    protected $table = 'tOrNumber';

    protected $fillable = [
        'LastNumber',
        'BrCode',
    ];

    public $timestamps = false;
}
