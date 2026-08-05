<?php

namespace App\Models\Treasury;

use App\Models\Finance\JvDvHead;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JvApprovalRequest extends Model
{
    use HasFactory;

    public const ACTION_DELETE = 'Delete';
    public const ACTION_UNPOST = 'Unpost';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DISAPPROVED = 'disapproved';

    protected $connection = 'tfinance';
    protected $table = 'trea_tbl_jv_approval_requests';

    protected $fillable = [
        'brcode',
        'branch',
        'jvnumber',
        'requested_by',
        'requested_by_name',
        'reason',
        'requested_action',
        'status',
        'approved_by',
        'approved_at',
        'disapproved_by',
        'disapproved_at',
        'disapproval_reason',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'disapproved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function jv()
    {
        return $this->belongsTo(JvDvHead::class, 'jvnumber', 'jvnumber')
            ->where('brcode', $this->brcode);
    }

    public function branchData()
    {
        return $this->belongsTo(LBBranch::class, 'brcode', 'BrCode');
    }
}



