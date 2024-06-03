<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tfin_gl extends Model
{
    use HasFactory;
    protected $table = 'tfin_gl';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
