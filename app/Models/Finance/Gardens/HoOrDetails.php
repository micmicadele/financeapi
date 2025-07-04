<?php

namespace App\Models\Finance\Gardens;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoOrDetails extends Model
{
    use HasFactory;

    protected $connection = 'HO_IARS';
    protected $table = 'tOrDetail';

    protected $primaryKey = 'UniqueId';

    protected $fillable = [
        'BrCode',
        'OrNumber',
        'GLCode',
        'GLName',
        'Debit',
        'Credit',
        'Remarks',
        'OrSource',
    ];

    public $timestamps = false;
}
