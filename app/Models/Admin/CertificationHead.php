<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CertificationHead extends Model
{
    use HasFactory;
    protected $connection = 'iams';
    protected $table = "tCertificationHead";
    public $primaryKey = "CertNumber";

    public $timestamps = false;
}
