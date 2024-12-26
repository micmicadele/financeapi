<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contrec extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tfin_contrec';
}
