<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CertificationBody extends Model
{
    use HasFactory;
    protected $connection = 'iams';
    protected $table = "tCertificationBody";
    public $primaryKey = "CertNumber";

    public $timestamps = false;
}
