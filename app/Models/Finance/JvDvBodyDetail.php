<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;

class JvDvBodyDetail extends Model
{
    use HasFactory;
    use TrimOnFetch;

    public $timestamps = false;
    protected $connection = 'tfinance';

    protected $table = 'tJvDvBodyDetail';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'brcode',
        'jvnumber',
        'acctcode',
        'acctname',
        'taxpayer',
        'tin',
        'gross',
        'debit',
        'credit',
        'details',
        'remarks',
        'uid',
        'atc_code',
        'cancelled',
        'canceldate',
    ];

    public function headForBranch()
    {
        return JvDvHead::query()
            ->where('brcode', $this->brcode)
            ->where('jvnumber', $this->jvnumber);
    }
}
