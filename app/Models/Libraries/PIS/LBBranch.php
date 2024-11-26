<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBBranch extends Model
{
    use HasFactory;

    protected $table = "lbBranch";

    protected $connection = 'pis';
    protected $primaryKey = 'BrCode';
    protected $keyType = 'string'; // Set key type to string

    public $timestamps = false;
}
