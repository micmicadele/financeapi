<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckBook extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = "tChckBook";
    public $primaryKey = "UID";
}
