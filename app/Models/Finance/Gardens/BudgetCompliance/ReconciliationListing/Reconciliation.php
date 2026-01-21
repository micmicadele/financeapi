<?php

namespace App\Models\Finance\Gardens\BudgetCompliance\ReconciliationListing;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reconciliation extends Model
{
    use TrimOnFetch;
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tReconciliation';
    protected $primaryKey = 'uid';
    protected $fillable =
    [
        "orsource",
        "ornumber",
        "brcode",
        "ordate",
        "refdoc",
        "tax_month",
        "seq_no",
        "tin",
        "registered_name",
        "last_name",
        "first_name",
        "middle_name",
        "address1",
        "address2",
        "gross_sales",
        "exempt_sales",
        "zero_rated_sales",
        "outputamt",
        "gtaxablesales",
        "posted",
        "postwhen",

    ];
    public $timestamps = false;
}
