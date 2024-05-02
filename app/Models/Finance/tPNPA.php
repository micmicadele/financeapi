<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tPNPA extends Model
{
    use HasFactory;
    
    protected $table = 'tPNPA';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
