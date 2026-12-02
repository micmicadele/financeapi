<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRM extends Model
{
    use HasFactory;

    // STATUSES
    public const STATUS_ACTIVE    = '';
    public const STATUS_RECALL    = 'Recall';
    public const STATUS_CANCELLED = 'Cancelled';

    // PREFIXES
    public const PREFIX_REINSTATED_FROM   = 'Reinstated from ';
    public const PREFIX_RESTRUCTURED_FROM = 'Restructured from ';
    public const PREFIX_TRANSFERRED_FROM  = 'Transferred from ';
    public const PREFIX_DOWNGRADED_FROM   = 'Downgraded from ';
    public const PREFIX_UPGRADED_FROM     = 'Upgraded from ';

    // PREFIXES FROM OLD
    public const PREFIX_TRANSFERRED_TO = 'Transferred to ';
    public const PREFIX_DOWNGRADED_TO  = 'Downgraded to ';
    public const PREFIX_UPGRADED_TO    = 'Upgraded to ';
    public const PREFIX_REINSTATED_TO  = 'Reinstated to ';

    // SUFFIXES
    public const SUFFIX_DM             = ' DM#';
    public const SUFFIX_JV             = ' JV#';
    public const SUFFIX_JV_STANDALONE  = 'JV#';

    public static function parseContStatus(string $status): array
    {
        $fromPrefixes = [
            self::PREFIX_REINSTATED_FROM,
            self::PREFIX_RESTRUCTURED_FROM,
            self::PREFIX_TRANSFERRED_FROM,
            self::PREFIX_DOWNGRADED_FROM,
            self::PREFIX_UPGRADED_FROM,
        ];

        $toPrefixes = [
            self::PREFIX_TRANSFERRED_TO,
            self::PREFIX_DOWNGRADED_TO,
            self::PREFIX_UPGRADED_TO,
            self::PREFIX_REINSTATED_TO,
        ];

        foreach ($fromPrefixes as $prefix) {
            if (str_starts_with($status, $prefix)) {
                $contract = substr($status, strlen($prefix), 11);
                $suffix   = substr($status, strlen($prefix) + 11);
                return [
                    'action'    => rtrim($prefix),
                    'direction' => 'from',
                    'contract'  => trim($contract),
                    'suffix'    => trim($suffix),
                ];
            }
        }

        foreach ($toPrefixes as $prefix) {
            if (str_starts_with($status, $prefix)) {
                $contract = substr($status, strlen($prefix), 11);
                $suffix   = substr($status, strlen($prefix) + 11);
                return [
                    'action'    => rtrim($prefix),
                    'direction' => 'to',
                    'contract'  => trim($contract),
                    'suffix'    => trim($suffix),
                ];
            }
        }

        return [
            'action'    => $status,
            'direction' => '',
            'contract'  => '',
            'suffix'    => '',
        ];
    }

    protected $table = 'tcrm';
    protected $connection = 'tfinance';
    protected $primaryKey = 'UniqueId';

    public $fillable = [
        'BrCode',
        'BookCode',
        'ContNumber',
        'ContDate',
        'Mi',
        'PayMode',
        'BegBal',
        'TrivBegBal',
        'EpiBegBal',
        'CaBegBal',
        'TrivCaBegBal',
        'EpiCaBegBal',
        'ReBegBal',
        'TrBegBal',
        'UpBegBal',
        'DwBegBal',
        'SJ',
        'TrivSJ',
        'EpiSJ',
        'CrjCs',
        'TrivCs',
        'EpiCs',
        'CrjDp',
        'TrivDp',
        'EpiDp',
        'CrjFp',
        'TrivFp',
        'EpiFp',
        'CrjInst',
        'TrivInst',
        'EpiInst',
        'AdjEntry',
        'TrivAdj',
        'EpiAdj',
        'CaBalAmt',
        'TrivCaBalAmt',
        'EpiCaBalAmt',
        'EndBal',
        'TrivEndBal',
        'EpiEndBal',
        'ContStatus',
        'DateFrom',
        'DateTo',
        'AreaId',
        'AreaName',
        'Others',
        'Posted',
        'DevCost',
    ];

    public $timestamps = false;
}
