<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;

class Employee extends Model
{
    use HasFactory;
    use TrimOnFetch;

    protected $connection = 'pis';
    protected $table = "tEmployee";

    public $timestamps = false;
}
