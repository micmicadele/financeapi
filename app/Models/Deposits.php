<?php

namespace App\Models;

use App\Models\Treasury\Files;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deposits extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "trea_tbl_deposits";
    public $primaryKey = "uid";
    public $timestamps = false;
    public $fillable = [
        'brcode',
        'acctcode',
        'amount',
        'collectiondate',
        'depositdate',
        'remarks',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];


    public function files()
    {
        return $this->hasMany(Files::class, 'reference_id', 'uid');
    }
}
