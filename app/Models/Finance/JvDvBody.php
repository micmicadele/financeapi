<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;


class JvDvBody extends Model
{
    use HasFactory;

    use TrimOnFetch;

    public $timestamps = false;
    protected $connection = 'tfinance';

    protected $table = 'tJvDvBody';
    protected $primaryKey = 'uniqueid';

    protected $fillable = [
        'brcode',
        'jvnumber',
        'acctcode',
        'acctname',
        'debit',
        'credit',
        'uniqueid',
        'remarks',
    ];

    public function headForBranch()
    {
        return JvDvHead::query()
            ->where('brcode', $this->brcode)
            ->where('jvnumber', $this->jvnumber);
    }
}
