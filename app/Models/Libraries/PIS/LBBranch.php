<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBBranch extends Model
{
    use HasFactory;

    protected $table = "lbBranch";
    // protected $primaryKey = 'BrCode';
    protected $connection = 'pis';

    public $timestamps = false;
}
