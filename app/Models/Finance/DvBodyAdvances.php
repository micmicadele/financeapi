<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DvBodyAdvances extends Model
{
    use HasFactory;
    protected $table = 'tDvBodyAdvances';
    protected $connection = 'sqlsrv';
    public $timestamps = false;
}
