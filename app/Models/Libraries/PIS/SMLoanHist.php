<?php

namespace App\Models\Libraries\PIS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMLoanHist extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = "tSMLoanHist";

    public $timestamps = false;
}
