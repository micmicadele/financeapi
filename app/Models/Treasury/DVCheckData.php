<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVCheckData extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "tDvChkData";
    public $primaryKey = "uid";

    public $timestamps = false;

    public $fillable = [
        'checkstatus',
        'updated_date',

    ];
}
