<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuParent extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "menu_parent";
    public $fillable = [
        'parent_code',
        'parent_name',
    ];
}
