<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tJvDvBodyDetail extends Model
{
    use HasFactory;
    protected $table = 'tjvdvbodydetail';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
