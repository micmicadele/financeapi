<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = "trea_tbl_notification";
    public $timestamps = false;

    public $fillable = [
        'notification_type',
        'transaction_id',
        'status',
        'date',
        'user_id',
    ];
}
