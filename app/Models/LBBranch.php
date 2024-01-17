<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBBranch extends Model
{
    use HasFactory;

    protected $connection = 'pis';

    protected $table = "lbBranch";
    protected $primaryKey = 'BranchID';
    public $timestamps = false;
}