<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAccess extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';

    protected $table = 'finance_user_access_menu';
    protected $primaryKey = 'emp_id';

    protected $fillable = [
        'emp_id',
        'menu_id',
        'program',
        'company',
        'brcodes',
        'access_level',
        'modified_by',

    ];

    public $timestamps = true;
}
