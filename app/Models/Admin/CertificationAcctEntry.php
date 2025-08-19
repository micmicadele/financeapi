<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CertificationAcctEntry extends Model
{
    use HasFactory;

    protected $connection = 'iams';
    protected $table = "tCertificationAcctEntry";
    public $primaryKey = "certnumber";


    public $timestamps = false;
}
