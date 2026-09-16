<?php

namespace App\Models\Finance\Gardens\AccountsPayable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RFVHead extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';

    protected $table = 'trfvhead';

    protected $fillable = [
        'rfvnum',
        'rfvdate',
        'rfvamount',
        'recipient',
        'particular',
        'brcode',
        'posted',
        'cancelled',
        'printed',
        'chkdate',
        'chknumber',
        'cvnumber',
        'rrfnum',
        'datefrom',
        'dateto',
        'remarks',
        'refno',
        'recid',
        'idnum',
        'jvnum',
        'addedby',
        'editedby',
        'encoded_from',
        'postedby',
        'preparedby',
        'preparedpos',
        'checkedby',
        'checkedpos',
        'auditedby',
        'auditedpos',
        'approvedby',
        'approvedpos',
        'rrfpreparedby',
        'rrfpreparedpos',
        'rrfcheckedby',
        'rrfcheckedpos',
        'rrfnotedby',
        'rrfnotedpos',
        'bankname',
        'vatable',
        'project_code',
    ];

    public $timestamps = false;

    public function bodyForBranch()
    {
        return RFVBody::query()
            ->where('brcode', $this->brcode)
            ->where('rfvnum', $this->rfvnum);
    }
}
