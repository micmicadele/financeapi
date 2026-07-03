<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Approvers extends Model
{
    use HasFactory;

    protected $connection = "tfinance";
    protected $table = "trea_lib_approvers";
    public $timestamps = false;

    protected $fillable = [
        'module_id',
        'user_id',
        'ordinal',
    ];

    public function module()
    {
        return $this->belongsTo(Modules::class, 'module_id');
    }
}
