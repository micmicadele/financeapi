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

    protected $casts = [
        'CertNumber' => 'string',
    ];

    public $timestamps = false;
}
