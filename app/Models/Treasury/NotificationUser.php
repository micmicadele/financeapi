<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationUser extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = "trea_tbl_notification_user";
    public $timestamps = false;

    public $fillable = [
        'notification_id',
        'user_id',
        'ordinal',
        'created_by',
        'is_read',
        'approved',
        'approved_at',
    ];
}
