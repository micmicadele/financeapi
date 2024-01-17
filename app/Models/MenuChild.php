<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuChild extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = "menu_child";
    public $fillable = [
        'child_code',
        'child_name',
        'parent_code',
    ];
}