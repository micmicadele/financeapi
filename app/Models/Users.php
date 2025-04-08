<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Users extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "users";
    public $fillable = [
        'EmpId',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'role',
        'status',
        'brcode',
    ];
}
