<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Modules extends Model
{
    use HasFactory;

    protected $connection = "tfinance";
    protected $table = "trea_lib_modules";
    public $timestamps = false;

    protected $fillable = [
        'module_name',
    ];

    public function approvers()
    {
        return $this->hasMany(Approvers::class, 'module_id');
    }
}
