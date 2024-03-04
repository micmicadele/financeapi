<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoAcct extends Model
{
    use HasFactory;

    use HasFactory;

    protected $table = "tHoAcct";
    // protected $primaryKey = 'BrCode';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
