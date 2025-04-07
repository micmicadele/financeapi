<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuUser extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "menu_user";
    public $fillable = [
        'EmpId',
        'child_code',
    ];
}
