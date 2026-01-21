<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationType extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = "trea_tbl_notification_type";
    public $timestamps = false;

    public $fillable = [
        'notification_label',

    ];
}
