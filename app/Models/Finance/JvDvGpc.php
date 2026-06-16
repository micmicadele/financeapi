<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;

class JvDvGpc extends Model
{
    use HasFactory;
    use TrimOnFetch;

    protected $table = 'tJvDvGpc';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
