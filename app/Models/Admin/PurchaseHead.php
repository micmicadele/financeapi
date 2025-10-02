<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseHead extends Model
{
    use HasFactory;
    protected $connection = 'iams';
    protected $table = "tPurchaseHead";

    public $timestamps = false;
}
