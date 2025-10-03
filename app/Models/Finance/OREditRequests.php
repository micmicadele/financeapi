<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OREditRequests extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'requests';
    protected $primaryKey = 'id';

    protected $fillable = [
        'OrNumber',
        'BrCode',
        'Status',
        'Type',
        'ApprovedBy'
    ];

    public $timestamps = false;
}
