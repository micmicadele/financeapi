<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRM extends Model
{
    use HasFactory;
    protected $table = 'tcrm';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
