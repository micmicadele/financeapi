<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tJvDvBody extends Model
{
    use HasFactory;
    protected $table = 'tjvdvbody';
    protected $connection = 'sqlsrv';
    protected $fillable = ["brcode", "jvnumber", "acctcode", "acctname", "debit", "credit", "uniqueid", "remarks"];
    public $timestamps = false;
}
