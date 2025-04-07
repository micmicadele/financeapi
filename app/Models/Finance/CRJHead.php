<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRJHead extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_crjhead';
    protected $connection = 'tfinance';
    public $primaryKey = 'uid';

    public $timestamps = false;
}
