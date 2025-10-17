<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;

class LBBranch extends Model
{
    use HasFactory;
    use TrimOnFetch;

    protected $connection = 'pis';
    protected $table = "lbBranch";
    protected $primaryKey = 'BrCode';
    protected $keyType = 'string';

    public $timestamps = false;
}
