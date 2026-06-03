<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\SJHead;
use App\Services\Finance\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting11_09182018 extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Entry point – POST (params from request body, not URL)
    // ──────────────────────────────────────────────────────────────────────────

    public function CRJPrinting11_09182018(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date',
            'end_period'   => 'required|date',
            'user_id'      => 'required',
        ]);

        $companyCode = trim($validated['company_code']);
        $brcode      = trim($validated['brcode']);
        $date1       = $validated['start_period'];
        $date2       = $validated['end_period'];
        $userId      = trim($validated['user_id']);
        $jvno        = date('Y-m', strtotime($date1));
        $repyear     = (int) date('Y', strtotime($date2));
        $rem         = $userId . ' [' . date('mdYHi') . ']';

        $db1 = ($brcode === '018') ? 'IARS' : 'IARS_' . $brcode;
        $lotTypeMap = $this->loadLotTypeMap($db1);

        $totals = [
            'gprlot'          => 0.0,
            'gprcrypt'        => 0.0,
            'gprentomb'       => 0.0,
            'gprplan'         => 0.0,
            'output'          => 0.0,
            'evat_crypt'      => 0.0,
            'evat_entomb'     => 0.0,
            'evat_plan'       => 0.0,
            'discount'        => 0.0,
            'disc_crypt'      => 0.0,
            'disc_entomb'     => 0.0,
            'vat_disc'        => 0.0,
            'vat_disc_crypt'  => 0.0,
        ];

        if (!$this->hasCrjHeadRecords($brcode, $date1, $date2)) {
            return response()->json(['message' => 'Cash Receipt Journal is not found.'], 404);
        }

        // Layer 3 — serve cached PDF directly (no DB calls, no JV writes)
        $cachedPdfPath = $this->cache->getPdfPath($brcode, $companyCode, 'crjprint11_09182018', $date1, $date2);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries and JV writes)
        $cachedView = $this->cache->getViewData($brcode, $companyCode, 'crjprint11_09182018', $date1, $date2);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('CRJ-LOTS_' . $date2 . '.pdf');
        }

        $coaTemplate = $this->buildChartOfAccountsMap($brcode, $date1, $date2);

        $crjRows = CRJHead::select(
            'uid',
            'payee',
            'ordate',
            'amount',
            'orsource',
            'ornumber',
            'orstatus',
            'contractnumber'
        )
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where(function ($q) use ($brcode) {
                        $q->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->where('brcode', $brcode)
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        // Build all CRJ entry objects up-front (one pass)
        $crjEntries = [];
        foreach ($crjRows as $row) {
            $crjEntries[] = $this->buildCrjEntry($row, $brcode, $db1, $lotTypeMap);
        }

        $branchDetails = $this->helpers->getBranch($brcode);
        $orsourceData  = [];
        $jv1arrdetails = [];

        $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

        foreach ($uniqueSources as $source) {
            $source     = trim($source);
            $sourceName = $this->cache->getOrSourceName($source);

            // COA map is re-zeroed per source inside buildBookEntries
            $coaMap = $coaTemplate;

            $orSourceResult = $this->buildOrSourceData($crjEntries, $source);
            $bookEntries    = $this->buildBookEntries($crjEntries, $source, $coaMap);

            $contyear = 0;
            $gpc      = [];

            if ($companyCode !== 'xxx') {
                $lotData = $this->lotGrossProfitComputation(
                    $brcode,
                    $repyear,
                    $date1,
                    $date2,
                    $source,
                    $lotTypeMap,
                    $jv1arrdetails,
                    $totals['gprlot'],
                    $totals['gprcrypt'],
                    $totals['output'],
                    $totals['evat_crypt'],
                    $contyear
                );

                $planData = $this->planGrossProfitComputation(
                    $brcode,
                    $repyear,
                    $contyear,
                    $date1,
                    $date2,
                    $source,
                    $jv1arrdetails,
                    $totals['evat_plan'],
                    $totals['gprplan']
                );

                $plusData = $this->plusGrossProfitComputation(
                    $brcode,
                    $repyear,
                    $contyear,
                    $date1,
                    $date2,
                    $source,
                    $jv1arrdetails,
                    $totals['gprplan'],
                    $totals['evat_plan']
                );

                $discountData = $this->discountGrossProfitComputation(
                    $brcode,
                    $repyear,
                    $contyear,
                    $date1,
                    $date2,
                    $source,
                    $lotTypeMap,
                    $totals['discount'],
                    $totals['vat_disc_crypt'],
                    $totals['vat_disc'],
                    $totals['disc_crypt']
                );

                $gpc = [
                    'lots' => $lotData      ?? [],
                    'plan' => $planData     ?? [],
                    'plus' => $plusData     ?? [],
                    'disc' => $discountData ?? [],
                ];
            }

            $key = $source . '^' . $sourceName;
            $orsourceData[$key] = [
                'orsource' => $orSourceResult,
                'accounts' => $bookEntries,
                'gpc'      => $gpc,
            ];
        }

        $jvInfo = [];
        try {
            DB::beginTransaction();
            $this->persistJvEntries($brcode, $date1, $date2, $jvno, $totals, $rem, $jvInfo);
            ksort($jvInfo);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error persisting JV entries: ' . $e->getMessage()], 500);
        }

        $breakdown = $this->buildBreakdown($jv1arrdetails);

        $header = [
            'draft'          => '',
            'jvno'           => $jvno . '-01',
            'title'          => 'CASH RECEIPT JOURNAL - LOTS',
            'print_name'     => 'CASH RECEIPT JOURNAL - LOTS',
            'branch_details' => $branchDetails['branch_name'],
            'start_period'   => $date1,
            'end_period'     => $date2,
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
        ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsourceData, 'breakdown' => $breakdown, 'jv_info' => $jvInfo]
        )->setPaper('folio', 'landscape');

        $viewData = ['header' => $header, 'body' => $orsourceData, 'breakdown' => $breakdown, 'jv_info' => $jvInfo];
        $this->cache->storeViewData($brcode, $companyCode, 'crjprint11_09182018', $date1, $date2, $viewData);
        $this->cache->storePdf($brcode, $companyCode, 'crjprint11_09182018', $date1, $date2, $pdf->output());

        return $pdf->stream('CRJ-LOTS_' . $date2 . '.pdf');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Guard – mirrors legacy first SQL
    // ──────────────────────────────────────────────────────────────────────────

    private function hasCrjHeadRecords(string $brcode, string $date1, string $date2): bool
    {
        return CRJHead::whereNotIn('uid', function ($query) use ($brcode) {
            $query->select('fin_tbl_crjhead_1.uid')
                ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                ->where('fin_tbl_crjhead_1.brcode', $brcode)
                ->where(function ($q) use ($brcode) {
                    $q->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                        ->orWhere('fin_tbl_areagpr.expansion', 1);
                })
                ->distinct();
        })
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->exists();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Lot-type map: areaid → 'crypt'|'entombment' (O(1) vs O(n) per entry)
    // ──────────────────────────────────────────────────────────────────────────

    private function loadLotTypeMap(string $db1): array
    {
        $rows = DB::table("{$db1}.dbo.tLots")
            ->selectRaw('RTRIM(AreaId) as AreaId, RTRIM(LotType) as LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->distinct()
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[strtolower(trim($row->AreaId))] = strtolower(trim($row->LotType));
        }

        return $map;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // COA map keyed by acctcode for O(1) lookup – includes crypt accounts
    // ──────────────────────────────────────────────────────────────────────────

    private function buildChartOfAccountsMap(string $brcode, string $date1, string $date2): array
    {
        $rows = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereNotIn('fin_tbl_crjsundries.acctcode', ['100 200-01', '400 200-01', '200 500-01'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $code = $row->acctcode;
            $name = is_null($row->acctname)
                ? ''
                : trim(str_replace(["'", '/'], ['`', '|'], $row->acctname));
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        foreach (
            [
                '100 200-01' => 'CONTRACTS RECEIVABLE LOT',
                '100 200-04' => 'CONTRACTS RECEIVABLE CRYPT',
                '100 200-07' => 'CONTRACTS RECEIVABLE EPI CRYPT',
                '400 200-01' => 'INTEREST INCOME - LOT',
                '400 200-02' => 'INTEREST INCOME - CRYPT',
                '200 500-01' => 'EVAT - OUTPUT TAX',
            ] as $code => $name
        ) {
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        return $map;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // CRJ entry builder – one object per CRJHead row
    // Removes redundant inner CRJHead::select('uid') re-query from legacy
    // ──────────────────────────────────────────────────────────────────────────

    private function buildCrjEntry(object $row, string $brcode, string $db1, array $lotTypeMap): array
    {
        $headuid    = $row->uid;
        $orsource   = $row->orsource;
        $ornumber   = $row->ornumber;
        $orstatus   = trim($row->orstatus);
        $contnumber = trim($row->contractnumber);
        $payee      = str_replace('`', "'", ucwords(strtolower($row->payee)));
        $ordate     = substr($row->ordate, 0, 10);
        $amount     = round((float) $row->amount, 2);
        $ltype      = $this->resolveLotType($contnumber, $brcode, $db1, $headuid, $lotTypeMap);

        $coltype   = [];
        $principal = [];
        $interest  = [];
        $intvat    = [];
        $acctcodes = [];
        $debits    = [];
        $credits   = [];
        $sunvats   = [];

        $lots = CRJLot::where('brcode', $brcode)
            ->where('paytype', '<>', 'reserve')
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($lots as $lot) {
            $coltype[]   = $lot->paytype;
            $principal[] = round((float) $lot->principal, 2);
            $interest[]  = round((float) $lot->interest, 2);
            $intvat[]    = round((float) $lot->vat, 2);
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($sundries as $sundry) {
            $acctcodes[] = trim($sundry->acctcode);
            $debits[]    = round((float) $sundry->debit,  2);
            $credits[]   = round((float) $sundry->credit, 2);
            $sunvats[]   = round((float) $sundry->vat,    2);
        }

        return [
            'brcode'    => $brcode,
            'orsrc'     => $orsource,
            'ordate'    => $ordate,
            'ornum'     => $ornumber,
            'contnum'   => $contnumber,
            'payee'     => $payee,
            'amount'    => $amount,
            'paytype'   => $coltype,
            'principal' => $principal,
            'interest'  => $interest,
            'intvat'    => $intvat,
            'acctcode'  => $acctcodes,
            'debit'     => $debits,
            'credit'    => $credits,
            'sunvat'    => $sunvats,
            'orstatus'  => $orstatus,
            'ltype'     => $ltype,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Lot-type resolver: epi → SJHead, crypt/entombment → pre-loaded map (O(1))
    // ──────────────────────────────────────────────────────────────────────────

    private function resolveLotType(
        string $contnumber,
        string $brcode,
        string $db1,
        int    $headuid,
        array  $lotTypeMap
    ): string {
        // 1. SJHead EPI flag
        $epi = SJHead::where('contno', $contnumber)
            ->where('brcode', $brcode)
            ->where('epi', 1)
            ->first();

        if ($epi) {
            return 'epi';
        }

        // 2. Classify by crypt/entombment via pre-loaded map
        $lotDetail = CRJLotDetail::select('areaid')
            ->where('headuid', $headuid)
            ->first();

        if (!$lotDetail) {
            return '';
        }

        $areaid = strtolower(trim($lotDetail->areaid));
        $ltype  = $lotTypeMap[$areaid] ?? '';

        // 3. Fallback: IARS tLots EPI tag
        if ($ltype === '') {
            $epiLot = DB::table("{$db1}.dbo.tLots")
                ->where('AreaId', $areaid)
                ->where('LotType', 'epi')
                ->first();

            if ($epiLot) {
                return 'epi';
            }
        }

        return $ltype;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // OR-source detail rows with running totals
    // ──────────────────────────────────────────────────────────────────────────

    private function buildOrSourceData(array $crjEntries, string $source): array
    {
        $rows      = [];
        $detailPri = 0.0;
        $detailInt = 0.0;
        $detailDr  = 0.0;
        $detailCr  = 0.0;
        $totalEvat = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) {
                continue;
            }

            $evat = 0.0;
            foreach ($entry['intvat'] as $v) {
                $evat += (float) $v;
            }
            foreach ($entry['sunvat'] as $v) {
                $evat += (float) $v;
            }
            $totalEvat += $evat;

            $contnumPrint = trim($entry['orstatus']) === 'CANCELLED'
                ? $entry['orstatus']
                : $entry['contnum'];

            $rows[] = [
                'ordate'    => $entry['ordate'],
                'ornum'     => $entry['ornum'],
                'contnum'   => $contnumPrint,
                'payee'     => $entry['payee'],
                'paytype'   => $entry['paytype'],
                'principal' => $entry['principal'],
                'intvat'    => $entry['interest'],
                'acctcode'  => $entry['acctcode'],
                'debit'     => $entry['debit'],
                'credit'    => $entry['credit'],
                'evat'      => $this->helpers->formatOrDash($evat),
            ];

            foreach ($entry['principal'] as $v) {
                $detailPri += (float) $v;
            }
            foreach ($entry['interest']  as $v) {
                $detailInt += (float) $v;
            }
            foreach ($entry['debit']     as $v) {
                $detailDr  += (float) $v;
            }
            foreach ($entry['credit']    as $v) {
                $detailCr  += (float) $v;
            }
        }

        return [
            'data'    => $rows,
            'summary' => [
                'principal' => $this->helpers->formatOrDash($detailPri),
                'interest'  => $this->helpers->formatOrDash($detailInt),
                'debit'     => $this->helpers->formatOrDash($detailDr),
                'credit'    => $this->helpers->formatOrDash($detailCr),
                'evat'      => $this->helpers->formatOrDash($totalEvat),
            ],
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Book-entries (COA) block – O(entries) via keyed map
    // Fixes O(n²): legacy did foreach($newcoa) inside foreach($crjEntries)
    // Handles lot / crypt / epi / entombment account segregation
    // ──────────────────────────────────────────────────────────────────────────

    private function buildBookEntries(array $crjEntries, string $source, array &$coaMap): array
    {
        $sumPrin     = 0.0;  // lot + entombment → 100 200-01
        $sumCrypt    = 0.0;  // crypt            → 100 200-04
        $sumEpi      = 0.0;  // epi              → 100 200-07
        $sumInte     = 0.0;  // lot interest     → 400 200-01
        $sumICrypt   = 0.0;  // crypt interest   → 400 200-02
        $sumIEpi     = 0.0;  // epi interest     → 400 200-02
        $sumVat      = 0.0;  // EVAT output      → 200 500-01
        $sumDr       = 0.0;
        $sumCr       = 0.0;

        // Reset balances for this source pass
        foreach ($coaMap as &$entry) {
            $entry['debit']  = 0.0;
            $entry['credit'] = 0.0;
        }
        unset($entry);

        foreach ($crjEntries as $suma) {
            if (trim($suma['orsrc']) !== $source) {
                continue;
            }

            $ltype = trim($suma['ltype']);

            foreach ($suma['principal'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'crypt'   => $sumCrypt += $amt,
                    'epi'     => $sumEpi   += $amt,
                    default   => $sumPrin  += $amt,
                };
                $sumCr += $amt;
            }

            foreach ($suma['interest'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'crypt'   => $sumICrypt += $amt,
                    'epi'     => $sumIEpi   += $amt,
                    default   => $sumInte   += $amt,
                };
                $sumCr += $amt;
            }

            foreach ($suma['intvat'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'crypt'   => $sumICrypt -= $amt,
                    'epi'     => $sumIEpi   -= $amt,
                    default   => $sumInte   -= $amt,
                };
                $sumVat += $amt;
            }

            foreach (array_keys($suma['acctcode']) as $h) {
                $code = trim($suma['acctcode'][$h]);
                $dr   = (float) $suma['debit'][$h];
                $cr   = (float) $suma['credit'][$h];
                $vat  = (float) $suma['sunvat'][$h];

                $sumDr += $dr;
                $sumCr += $cr;

                if ($code === '200 500-01') {
                    $sumVat += $cr;
                }
                $sumVat += $vat;

                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit']  += $dr;
                    $coaMap[$code]['credit'] += ($cr - $vat);
                }
            }
        }

        foreach (
            [
                '100 200-01' => $sumPrin,
                '100 200-04' => $sumCrypt,
                '100 200-07' => $sumEpi,
                '400 200-01' => $sumInte,
                '400 200-02' => $sumICrypt + $sumIEpi,
                '200 500-01' => $sumVat,
            ] as $code => $value
        ) {
            if (isset($coaMap[$code])) {
                $coaMap[$code]['credit'] = $value;
            }
        }

        ksort($coaMap);

        $accountRows = [];
        foreach ($coaMap as $entry) {
            $dr = round((float) $entry['debit'],  2);
            $cr = round((float) $entry['credit'], 2);

            if ($dr == 0 && $cr == 0) {
                continue;
            }

            $accountRows[] = [
                'acctcode' => $entry['acctcode'],
                'acctname' => $entry['acctname'],
                'pdr'      => $this->helpers->formatOrDash($dr),
                'pcr'      => $this->helpers->formatOrDash($cr),
            ];
        }

        if (empty($accountRows)) {
            return [];
        }

        return [
            'data'    => $accountRows,
            'summary' => [
                'debit'  => $this->helpers->formatOrDash($sumDr),
                'credit' => $this->helpers->formatOrDash($sumCr),
            ],
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // JV persistence – called once after OR-source loop, wrapped in transaction
    // Fixes: original createJournalVoucher() had no DB::beginTransaction/commit
    // ──────────────────────────────────────────────────────────────────────────

    private function persistJvEntries(
        string $brcode,
        string $date1,
        string $date2,
        string $jvno,
        array  $totals,
        string $rem,
        array  &$jvInfo
    ): void {
        $jvno1 = $jvno . '-01';
        $jvno2 = $jvno . '-03';
        $jvInfo = [$jvno1 => [], $jvno2 => []];

        $gprlot     = $totals['gprlot'];
        $gprcrypt   = $totals['gprcrypt'];
        $gprentomb  = $totals['gprentomb'];
        $gprplan    = $totals['gprplan'];
        $output     = $totals['output'];
        $disc       = $totals['discount'];
        $discCrypt  = $totals['disc_crypt'];
        $discEntomb = $totals['disc_entomb'];
        $vatDisc    = $totals['vat_disc'];
        $vatDiscCrypt  = $totals['vat_disc_crypt'];
        $evatCrypt  = $totals['evat_crypt'];
        $evatEntomb = $totals['evat_entomb'];
        $evatPlan   = $totals['evat_plan'];

        if (!($gprlot > 0 || $gprplan > 0 || $gprcrypt > 0 || $gprentomb > 0 || $output > 0 || $disc > 0)) {
            return;
        }

        CRJjvEntry::where('brcode', $brcode)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->where('bookcode', $brcode)
            ->where('expansion', 0)
            ->delete();

        // JV #1 – Realization of GPR
        if ($gprlot > 0 || $gprentomb > 0) {
            $debit = $gprlot + $gprentomb;
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno1, '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $debit, 0.0, 0, $rem));
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $debit, 0.0);
        }
        if ($gprcrypt > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno1, '200 400-04', 'UNREALIZED GROSS PROFIT CRYPT', $gprcrypt, 0.0, 0, $rem));
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-04', 'UNREALIZED GROSS PROFIT CRYPT', $gprcrypt, 0.0);
        }
        if ($gprplan > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno1, '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0.0, 0, $rem));
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0.0);
        }

        if ($gprlot > 0 || $gprentomb > 0) {
            $credit = $gprlot + $gprentomb;
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno1, '400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $credit, 0, $rem));
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $credit);
        }
        if ($gprcrypt > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno1, '400 100-10', 'REALIZED GROSS PROFIT - CRYPT', 0.0, $gprcrypt, 0, $rem));
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-10', 'REALIZED GROSS PROFIT - CRYPT', 0.0, $gprcrypt);
        }
        if ($gprplan > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno1, '400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan, 0, $rem));
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan);
        }

        if ($gprlot > 0 || $gprcrypt > 0 || $gprentomb > 0 || $gprplan > 0) {
            $tot = $gprlot + $gprcrypt + $gprentomb + $gprplan;
            $jvInfo[$jvno1][] = $this->helpers->jvLine('', 'TOTAL', $tot, $tot);
        }

        // JV #3 – Adjustments on rebates and discounts
        if ($output > 0 || $disc > 0 || $discCrypt > 0 || $evatCrypt > 0) {
            $ugpCrypt  = $discCrypt   + $vatDiscCrypt + $evatCrypt;
            $ugpEntomb = $discEntomb  + $evatEntomb;
            $ugpLot    = $disc        + $vatDisc     + $output    + $ugpEntomb;
            $ugpPlan   = $evatPlan;

            if ($ugpLot > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno2, '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0, 0, $rem));
                $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0);
            }
            if ($ugpCrypt > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno2, '200 400-04', 'UNREALIZED GROSS PROFIT CRYPT', $ugpCrypt, 0.0, 0, $rem));
                $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-04', 'UNREALIZED GROSS PROFIT CRYPT', $ugpCrypt, 0.0);
            }
            if ($ugpPlan > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno2, '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0, 0, $rem));
                $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0);
            }
        }

        $disTotalDiscount = $disc + $discCrypt + $discEntomb;
        if ($disTotalDiscount > 0) {
            $credit = $disTotalDiscount + $vatDisc + $vatDiscCrypt;
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno2, '502 210', 'REBATES AND DISCOUNTS', 0.0, $credit, 0, $rem));
            $jvInfo[$jvno2][] = $this->helpers->jvLine('502 210', 'REBATES AND DISCOUNTS', 0.0, $credit);
        }

        $disTotalOutput = $output + $evatCrypt + $evatEntomb + $evatPlan;
        if ($disTotalOutput > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $date1, $date2, $jvno2, '200 500-01', 'EVAT - OUTPUT TAX', 0.0, $disTotalOutput, 0, $rem));
            $jvInfo[$jvno2][] = $this->helpers->jvLine('200 500-01', 'EVAT - OUTPUT TAX', 0.0, $disTotalOutput);
        }

        if ($output > 0 || $disc > 0 || $discCrypt > 0) {
            $tot = $disTotalDiscount + $vatDisc + $vatDiscCrypt + $disTotalOutput;
            $jvInfo[$jvno2][] = $this->helpers->jvLine('', 'TOTAL', $tot, $tot);
        }
    }

    private function jvEntryData(
        string $brcode,
        string $date1,
        string $date2,
        string $jvno,
        string $acctcode,
        string $acctname,
        float  $debit,
        float  $credit,
        int    $expansion,
        string $remarks = ''
    ): array {
        return [
            'brcode'    => $brcode,
            'bookcode'  => $brcode,
            'date1'     => $date1,
            'date2'     => $date2,
            'jvno'      => $jvno,
            'acctcode'  => $acctcode,
            'acctname'  => $acctname,
            'debit'     => $debit,
            'credit'    => $credit,
            'expansion' => $expansion,
            'remarks'   => $remarks,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Breakdown of per-year lot/plan profits (jv1arrdetails → view table)
    // Removes the dead $jv3_details variable from the legacy file
    // ──────────────────────────────────────────────────────────────────────────

    private function buildBreakdown(array $jv1arrdetails): array
    {
        if (empty($jv1arrdetails)) {
            return [];
        }

        sort($jv1arrdetails);
        $txonlot  = 0.0;
        $txonplan = 0.0;
        $rows     = [];

        foreach ($jv1arrdetails as $row) {
            $xonlot  = max(0.0, (float) $row['onlot']);
            $xonplan = max(0.0, (float) $row['onplan']);
            $txonlot  += $xonlot;
            $txonplan += $xonplan;

            $rows[] = [
                'xcontyear' => $row['contyear'],
                'xonlot'    => $xonlot  != 0 ? number_format($xonlot,  2) : '-',
                'xonplan'   => $xonplan != 0 ? number_format($xonplan, 2) : '-',
            ];
        }

        $rows[] = [
            'xcontyear' => 'TOTAL',
            'xonlot'    => $txonlot  != 0 ? number_format($txonlot,  2) : '-',
            'xonplan'   => $txonplan != 0 ? number_format($txonplan, 2) : '-',
        ];

        return $rows;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Gross profit – LOT (crypt/entombment aware, same query structure as legacy)
    // ──────────────────────────────────────────────────────────────────────────

    private function lotGrossProfitComputation(
        string $brcode,
        int    $repyear,
        string $date1,
        string $date2,
        string $source,
        array  $lotTypeMap,
        array  &$jv1arrdetails,
        float  &$totalgprlot,
        float  &$totalgprcrypt,
        float  &$totaloutput,
        float  &$totalevat_crypt,
        int    &$contyear
    ): array {
        $lotRows = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($q) use ($brcode) {
                $q->select('headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $gprLotData  = [];
        $prevAreaid  = '';
        $area        = '';
        $header      = 0;

        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0.0;

        foreach ($lotRows as $row) {
            if (trim($row->orsource) !== $source) {
                continue;
            }

            $contyear   = (int) $row->contractyear;
            $rowAreaid  = strtolower(trim($row->areaid));
            $areaname   = trim($row->areaname);
            $disLtype   = $lotTypeMap[$rowAreaid] ?? 'lot';

            if ($header > 0 && $prevAreaid !== $rowAreaid) {
                $gprLotData[$area]['subtotal'] = [
                    'col11' => $col11,
                    'col21' => $col21,
                    'col31' => $col31,
                    'col41' => $col41,
                    'col51' => $col51,
                    'col61' => $col61,
                    'col71' => $col71,
                    'col81' => $col81,
                    'col91' => $col91,
                    'colx1' => $colx1,
                    'col101' => $col101,
                ];
                $area = '';
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0.0;
            }

            if ($prevAreaid !== $rowAreaid) {
                $prevAreaid = $rowAreaid;
                $area       = $rowAreaid . '-' . $areaname;
            }

            if (!isset($gprLotData[$area])) {
                $gprLotData[$area] = ['data' => [], 'subtotal' => []];
            }

            [$gpr, $devcost] = $this->helpers->getGprDevcostByAreaId($brcode, $rowAreaid, $contyear, $repyear);

            // Total cash principal for this area/year
            $cash = $this->getTotalPayType($brcode, $rowAreaid, $contyear, $source, $date1, $date2, 'cash');
            $cashlot = 0;

            // Count lots paid in cash (replicates legacy logic exactly)
            $rscount = CRJLotDetail::select('lotid', 'lotprice', 'principal')
                ->whereIn('headuid', function ($q) use ($brcode, $source, $date1, $date2) {
                    $q->select('uid')->from('fin_tbl_crjhead')
                        ->where('brcode', $brcode)->where('orsource', $source)
                        ->whereBetween('ordate', [$date1, $date2]);
                })
                ->where('contractyear', $contyear)->where('orsource', $source)
                ->where('brcode', $brcode)->where('areaid', $rowAreaid)->where('paytype', 'cash')
                ->get();

            foreach ($rscount as $rslote) {
                $dis_lotid = explode('-', $rslote['lotid']);
                if (count($dis_lotid) > 3) {
                    $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                    $perlot50  = round(floatval($rslote['lotprice']) * 0.775, 2);
                    $perdisc   = round(floatval($rslote['principal']) / $pernolots, 2);
                    $perprin   = round(floatval($rslote['principal']), 2);
                    if ($perdisc < $perlot50) {
                        $perlot1 = floatval($rslote['lotprice']) - 15000;
                        for ($i = 1; $i <= $pernolots; $i++) {
                            if ($perprin >= $perlot1 * $i && $perprin <= floatval($rslote['lotprice']) * $i) {
                                $cashlot += $i;
                                break;
                            }
                        }
                    } else {
                        $cashlot += $pernolots;
                    }
                } else {
                    $cashlot++;
                }
            }

            $rscount2 = CRJLotDetail::selectRaw('SUM(addlot) AS total1, SUM(dedlot) AS total2, SUM(newpcf) AS total3')
                ->whereIn('headuid', function ($q) use ($brcode, $source, $date1, $date2) {
                    $q->select('uid')->from('fin_tbl_crjhead')
                        ->where('brcode', $brcode)->where('orsource', $source)
                        ->whereBetween('ordate', [$date1, $date2]);
                })
                ->where('contractyear', $contyear)->where('orsource', $source)
                ->where('brcode', $brcode)->where('areaid', $rowAreaid)->where('paytype', 'cash')
                ->first();

            $addlot = (int) ($rscount2->total1 ?? 0);
            $dedlot = (int) ($rscount2->total2 ?? 0);
            $newpcf = (int) ($rscount2->total3 ?? 0);

            $cashPcf         = $newpcf != 0 ? (float) $newpcf : round($cash * 0.1, 2);
            $cashVat         = $cash - round($cash / 1.12, 2);
            $cashDev         = $devcost * ($cashlot + $addlot - $dedlot);
            $cashNetOfPcfVat = $cash - ($cashPcf + $cashVat);
            $cashGrossProfit = $cashNetOfPcfVat - $cashDev;

            // Discount from rebates account (502 210) matched by area/year
            $disc = 0.0;
            $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                ->whereIn('headuid', function ($q) use ($brcode, $source, $date1, $date2) {
                    $q->select('uid')->from('fin_tbl_crjhead')
                        ->where('brcode', $brcode)->where('orsource', $source)
                        ->whereBetween('ordate', [$date1, $date2]);
                })
                ->where('acctcode', '502 210')->where('orsource', $source)->where('brcode', $brcode)
                ->get();

            foreach ($rsornya as $rownya) {
                $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                    ->where('orsource', $rownya['orsource'])
                    ->where('ornumber', $rownya['ornumber'])
                    ->first();
                if (
                    $rstotalnya
                    && strtolower(trim($rstotalnya->areaid)) === $rowAreaid
                    && (int) $rstotalnya->contractyear === $contyear
                ) {
                    $disc += (float) $rownya['debit'] - (float) $rownya['credit'];
                }
            }

            $fp   = $this->getTotalPayType($brcode, $rowAreaid, $contyear, $source, $date1, $date2, 'fp');
            $dp   = $this->getTotalPayType($brcode, $rowAreaid, $contyear, $source, $date1, $date2, 'dp');
            $inst = $this->getTotalPayType($brcode, $rowAreaid, $contyear, $source, $date1, $date2, 'installment');

            $instPcf         = round(($dp + $fp + $inst - $disc) * 0.1, 2);
            $instVat         = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
            $instGrossProfit = round((($dp + $fp + $inst - $disc) - ($instPcf + $instVat)) * $gpr, 2);

            if ($disLtype === 'crypt') {
                $totalgprcrypt   += $cashGrossProfit + $instGrossProfit;
                $totalevat_crypt += $cashVat + $instVat;
            } else {
                // lot and entombment share the same GPR bucket
                $totalgprlot  += $cashGrossProfit + $instGrossProfit;
                $totaloutput  += $cashVat + $instVat;
            }

            $col1    = round($cash, 2);
            $col2    = round($cashPcf + $cashVat, 2);
            $col3    = round($cashDev, 2);
            $col4    = round($cashGrossProfit, 2);
            $col5    = round($dp, 2);
            $col6    = round($fp, 2);
            $col7    = round($inst, 2);
            $col8    = round($instPcf + $instVat, 2);
            $col9a   = round($dp + $fp + $inst, 2);
            $coldisc = round($disc, 4);
            $col9    = round($gpr, 4);
            $col10   = round($instGrossProfit, 2);

            $col11  += $cash;
            $col21  += ($cashPcf + $cashVat);
            $col31  += $cashDev;
            $col41  += $cashGrossProfit;
            $col51  += $dp;
            $col61  += $fp;
            $col71  += $inst;
            $col81  += ($instPcf + $instVat);
            $col101 += $instGrossProfit;
            $col91  += $dp + $fp + $inst;
            $colx1  += $disc;

            $gcol11  += $cash;
            $gcol21  += ($cashPcf + $cashVat);
            $gcol31  += $cashDev;
            $gcol41  += $cashGrossProfit;
            $gcol51  += $dp;
            $gcol61  += $fp;
            $gcol71  += $inst;
            $gcol81  += ($instPcf + $instVat);
            $gcol101 += $instGrossProfit;
            $gcol91  += $dp + $fp + $inst;
            $gcolx1  += $disc;

            if ($contyear >= 1976) {
                $this->upsertJv1ArDetail($jv1arrdetails, $contyear, $cashGrossProfit + $instGrossProfit, 0.0);

                $gprLotData[$area]['data'][] = [
                    'contyear' => $contyear,
                    'col1'     => $col1,
                    'col2'    => $col2,
                    'col3'  => $col3,
                    'col4'     => $col4,
                    'col5'    => $col5,
                    'col6'  => $col6,
                    'col7'     => $col7,
                    'col9a'   => $col9a,
                    'coldisc' => $coldisc,
                    'col8'     => $col8,
                    'col9'    => $col9,
                    'col10' => $col10,
                ];
            }

            $header++;

            $gprLotData[$area]['subtotal'] = [
                'col11' => $col11,
                'col21' => $col21,
                'col31' => $col31,
                'col41' => $col41,
                'col51' => $col51,
                'col61' => $col61,
                'col71' => $col71,
                'col81' => $col81,
                'col91' => $col91,
                'colx1' => $colx1,
                'col101' => $col101,
            ];
        }

        if (isset($gprLotData[$area]['data'])) {
            $gprLotData['grand_total'] = [
                'gcol11' => $gcol11,
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
                'gcol61' => $gcol61,
                'gcol71' => $gcol71,
                'gcol81' => $gcol81,
                'gcol91' => $gcol91,
                'gcolx1' => $gcolx1,
                'gcol101' => $gcol101,
            ];
        }

        return $gprLotData;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Gross profit – PLAN (Trivantage)
    // Fixes: original added $total_vat_plan twice per year iteration
    // Removes: dead $ggcol accumulators
    // ──────────────────────────────────────────────────────────────────────────

    private function planGrossProfitComputation(
        string $brcode,
        int    $repyear,
        int    $contyear,
        string $date1,
        string $date2,
        string $source,
        array  &$jv1arrdetails,
        float  &$totalevat_plan,
        float  &$totalgprplan
    ): array {
        $planGprData = ['data' => [], 'subtotal' => [], 'grandtotal' => []];
        $disyr       = (int) date('Y');

        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0.0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            [$gprTriv,] = $this->helpers->getGprDevcostByAreaName($brcode, 'TRIVANTAGE', $yr, $contyear, $repyear);

            [$totaldr1, $totalcr1] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'cash');
            [$totaldr2, $totalcr2] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'dp');
            [$totaldr3, $totalcr3] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'fp');
            [$totaldr4, $totalcr4] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'installment');

            if (
                $totaldr1 == 0 && $totalcr1 == 0 &&
                $totaldr2 == 0 && $totalcr2 == 0 &&
                $totaldr3 == 0 && $totalcr3 == 0 &&
                $totaldr4 == 0 && $totalcr4 == 0
            ) {
                continue;
            }

            $net1       = $totalcr1 - $totaldr1;
            $cashVat    = $net1 - round($net1 / 1.12, 2);
            $cashCost   = 60.0;
            $cashProfit = $net1 - ($cashVat + $cashCost);

            $col1  = $net1 != 0 ? round($net1, 2) : 0.0;
            $col2  = round($cashVat, 2);
            $col3  = $net1 > 0 ? round($cashCost, 2) : 0.0;
            $col4  = $net1 > 0 ? round($cashProfit, 2) : 0.0;
            $col5  = round($totalcr2 - $totaldr2, 2);
            $col6  = round($totalcr3 - $totaldr3, 2);
            $col7  = round($totalcr4 - $totaldr4, 2);

            $col7a1    = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
            $col7a     = round($col7a1, 2);
            $instVat   = $col7a1 - round($col7a1 / 1.12, 2);
            $instProfit = round(($col7a1 - $instVat) * $gprTriv, 2);

            if ($cashProfit >= 0) {
                $totalgprplan += $cashProfit + $instProfit;
            } else {
                $totalgprplan += $instProfit;
            }
            $totalevat_plan += $cashVat + $instVat;

            $col8  = round($instVat, 2);
            $col9  = round($gprTriv, 4);
            $col10 = round($instProfit, 2);

            $col11 += $net1;
            $col21 += $cashVat;
            if ($net1 > 0) {
                $col31 += $cashCost;
                $col41 += $cashProfit;
            }
            $col51  += ($totalcr2 - $totaldr2);
            $col61  += ($totalcr3 - $totaldr3);
            $col71  += ($totalcr4 - $totaldr4);
            $col81  += $col7a1;
            $col91  += $instVat;
            $col101 += $instProfit;

            $gcol11 += $net1;
            $gcol21 += $cashVat;
            if ($net1 > 0) {
                $gcol31 += $cashCost;
                $gcol41 += $cashProfit;
            }
            $gcol51  += ($totalcr2 - $totaldr2);
            $gcol61  += ($totalcr3 - $totaldr3);
            $gcol71  += ($totalcr4 - $totaldr4);
            $gcol81  += $col7a1;
            $gcol91  += $instVat;
            $gcol101 += $instProfit;

            if ($yr >= 1976) {
                $this->upsertJv1ArDetail($jv1arrdetails, $yr, 0.0, $instProfit);

                $planGprData['data'][] = [
                    'yr'    => $yr,
                    'col1'  => $col1,
                    'col2'  => $col2,
                    'col3'  => $col3,
                    'col4'  => $col4,
                    'col5'  => $col5,
                    'col6'  => $col6,
                    'col7'  => $col7,
                    'col7a' => $col7a,
                    'col8'  => $col8,
                    'col9'  => $col9,
                    'col10' => $col10,
                ];
            }
        }

        if (!empty($planGprData['data'])) {
            $planGprData['subtotal'][] = [
                'col11' => $col11,
                'col21' => $col21,
                'col31' => $col31,
                'col41' => $col41,
                'col51' => $col51,
                'col61' => $col61,
                'col71' => $col71,
                'col81' => $col81,
                'col91' => $col91,
                'col101' => $col101,
            ];
            $planGprData['grandtotal'][] = [
                'gcol11' => $gcol11,
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
                'gcol61' => $gcol61,
                'gcol71' => $gcol71,
                'gcol81' => $gcol81,
                'gcol91' => $gcol91,
                'gcol101' => $gcol101,
            ];
        }

        return $planGprData;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Gross profit – PLUS (Trivantage Plus)
    // Same double-vat and triple-accumulator fixes as plan
    // ──────────────────────────────────────────────────────────────────────────

    private function plusGrossProfitComputation(
        string $brcode,
        int    $repyear,
        int    $contyear,
        string $date1,
        string $date2,
        string $source,
        array  &$jv1arrdetails,
        float  &$totalgprplan,
        float  &$totalevat_plan
    ): array {
        $plusGprData = ['data' => [], 'subtotal' => [], 'grand_total' => []];
        $disyr       = (int) date('Y');

        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0.0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            [$gprPlus,] = $this->helpers->getGprDevcostByAreaName($brcode, 'TRIVANTAGE PLUS', $yr, $contyear, $repyear);

            [$totaldr1, $totalcr1] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'cash');
            [$totaldr2, $totalcr2] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'dp');
            [$totaldr3, $totalcr3] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'fp');
            [$totaldr4, $totalcr4] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'installment');

            if (
                $totaldr1 == 0 && $totalcr1 == 0 &&
                $totaldr2 == 0 && $totalcr2 == 0 &&
                $totaldr3 == 0 && $totalcr3 == 0 &&
                $totaldr4 == 0 && $totalcr4 == 0
            ) {
                continue;
            }

            $net1       = $totalcr1 - $totaldr1;
            $cashVat    = $net1 - round($net1 / 1.12, 2);
            $cashCost   = 60.0;
            $cashProfit = $net1 - ($cashVat + $cashCost);

            $col1  = $net1 != 0 ? round($net1, 2) : 0.0;
            $col2  = round($cashVat, 2);
            $col3  = $net1 > 0 ? round($cashCost, 2) : 0.0;
            $col4  = $net1 > 0 ? round($cashProfit, 2) : 0.0;
            $col5  = round($totalcr2 - $totaldr2, 2);
            $col6  = round($totalcr3 - $totaldr3, 2);
            $col7  = round($totalcr4 - $totaldr4, 2);

            $col7a1    = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
            $col7a     = round($col7a1, 2);
            $instVat   = $col7a1 - round($col7a1 / 1.12, 2);
            $instProfit = round(($col7a1 - $instVat) * $gprPlus, 2);

            if ($cashProfit >= 0) {
                $totalgprplan += $cashProfit + $instProfit;
            } else {
                $totalgprplan += $instProfit;
            }
            $totalevat_plan += $cashVat + $instVat;

            $col8  = round($instVat, 2);
            $col9  = round($gprPlus, 4);
            $col10 = round($instProfit, 2);

            $col11 += $net1;
            $col21 += $cashVat;
            if ($net1 > 0) {
                $col31 += $cashCost;
                $col41 += $cashProfit;
            }
            $col51  += ($totalcr2 - $totaldr2);
            $col61  += ($totalcr3 - $totaldr3);
            $col71  += ($totalcr4 - $totaldr4);
            $col81  += $col7a1;
            $col91  += $instVat;
            $col101 += $instProfit;

            $gcol11 += $net1;
            $gcol21 += $cashVat;
            if ($net1 > 0) {
                $gcol31 += $cashCost;
                $gcol41 += $cashProfit;
            }
            $gcol51  += ($totalcr2 - $totaldr2);
            $gcol61  += ($totalcr3 - $totaldr3);
            $gcol71  += ($totalcr4 - $totaldr4);
            $gcol81  += $col7a1;
            $gcol91  += $instVat;
            $gcol101 += $instProfit;

            if ($yr >= 1976) {
                $this->upsertJv1ArDetail($jv1arrdetails, $yr, 0.0, $instProfit);

                $plusGprData['data'][] = [
                    'yr'    => $yr,
                    'col1'  => $col1,
                    'col2'  => $col2,
                    'col3'  => $col3,
                    'col4'  => $col4,
                    'col5'  => $col5,
                    'col6'  => $col6,
                    'col7'  => $col7,
                    'col7a' => $col7a,
                    'col8'  => $col8,
                    'col9'  => $col9,
                    'col10' => $col10,
                ];
            }
        }

        if (!empty($plusGprData['data'])) {
            $plusGprData['subtotal'][] = [
                'col11' => $col11,
                'col21' => $col21,
                'col31' => $col31,
                'col41' => $col41,
                'col51' => $col51,
                'col61' => $col61,
                'col71' => $col71,
                'col81' => $col81,
                'col91' => $col91,
                'col101' => $col101,
            ];
            $plusGprData['grand_total'][] = [
                'gcol11' => $gcol11,
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
                'gcol61' => $gcol61,
                'gcol71' => $gcol71,
                'gcol81' => $gcol81,
                'gcol91' => $gcol91,
                'gcol101' => $gcol101,
            ];
        }

        return $plusGprData;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Gross profit – DISCOUNT
    // Fixes: $discount_subtotal was set but never used (dead code)
    // Adds crypt lot-type bucket
    // ──────────────────────────────────────────────────────────────────────────

    private function discountGrossProfitComputation(
        string $brcode,
        int    $repyear,
        int    $contyear,
        string $date1,
        string $date2,
        string $source,
        array  $lotTypeMap,
        float  &$totaldiscount,
        float  &$total_vat_disc_crypt,
        float  &$total_vat_disc,
        float  &$totaldisc_crypt
    ): array {
        $discRows = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($q) use ($brcode) {
                $q->select('headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $discountGprData = [];
        $prevAreaid      = '';
        $area            = '';
        $printba         = false;
        $header          = 0;

        $col11 = $col21 = $col31 = $col41 = $col51 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0.0;

        foreach ($discRows as $row) {
            if (trim($row->orsource) !== $source) {
                continue;
            }

            $rowContyear = (int) $row->contractyear;
            $rowAreaid   = strtolower(trim($row->areaid));
            $areaname    = trim($row->areaname);
            $disLtype    = $lotTypeMap[$rowAreaid] ?? 'lot';

            if ($header > 0 && $prevAreaid !== $rowAreaid) {
                if (!empty($discountGprData[$area]['data'])) {
                    $discountGprData[$area]['subtotal'] = [
                        'col11' => $col11,
                        'col21' => $col21,
                        'col31' => $col31,
                        'col41' => $col41,
                        'col51' => $col51,
                    ];
                }
                $col11 = $col21 = $col31 = $col41 = $col51 = 0.0;
            }

            if ($prevAreaid !== $rowAreaid) {
                $prevAreaid = $rowAreaid;
                $area       = $rowAreaid . '-' . $areaname;
            }

            if (!isset($discountGprData[$area])) {
                $discountGprData[$area] = ['data' => [], 'subtotal' => []];
            }

            [$gpr,] = $this->helpers->getGprDevcostByAreaId($brcode, $rowAreaid, $rowContyear, $repyear);

            $discyear = 0.0;
            $rsornya  = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                ->whereIn('headuid', function ($q) use ($brcode, $source, $date1, $date2) {
                    $q->select('uid')->from('fin_tbl_crjhead')
                        ->where('brcode', $brcode)->where('orsource', $source)
                        ->whereBetween('ordate', [$date1, $date2]);
                })
                ->where('acctcode', '502 210')->where('orsource', $source)->where('brcode', $brcode)
                ->get();

            foreach ($rsornya as $rownya) {
                $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                    ->where('orsource', $rownya['orsource'])
                    ->where('ornumber', $rownya['ornumber'])
                    ->first();
                if (
                    $rstotalnya
                    && strtolower(trim($rstotalnya->areaid)) === $rowAreaid
                    && (int) $rstotalnya->contractyear === $rowContyear
                ) {
                    $discyear += (float) $rownya['debit'] - (float) $rownya['credit'];
                }
            }

            if ($discyear != 0) {
                $printba   = true;
                $discPcf   = round($discyear * 0.1, 2);
                $discVat   = $discyear - round($discyear / 1.12, 2);
                $discNet   = $discyear - ($discPcf + $discVat);
                $discGpr   = round($discNet * $gpr, 2);
                $discNetd  = $discyear - $discGpr - $discVat;

                if ($disLtype === 'crypt') {
                    $total_vat_disc_crypt += $discVat;
                    $totaldisc_crypt     += $discGpr;
                } else {
                    $total_vat_disc += $discVat;
                    $totaldiscount  += $discGpr;
                }

                $col1 = round($discyear, 2);
                $col2 = round($discPcf + $discVat, 2);
                $col3 = round($discNet, 2);
                $col4 = round($gpr, 4);
                $col5 = round($discGpr, 2);
                $col6 = round($discNetd, 2);

                $col11  += $discyear;
                $col21  += ($discPcf + $discVat);
                $col31  += $discNet;
                $col41  += $discGpr;
                $col51  += $discNetd;
                $gcol11 += $discyear;
                $gcol21 += ($discPcf + $discVat);
                $gcol31 += $discNet;
                $gcol41 += $discGpr;
                $gcol51 += $discNetd;

                $discountGprData[$area]['data'][] = [
                    'contyear' => $rowContyear,
                    'col1' => $col1,
                    'col2' => $col2,
                    'col3' => $col3,
                    'col4' => $col4,
                    'col5' => $col5,
                    'col6' => $col6,
                ];
            }

            $header++;

            if (!empty($discountGprData[$area]['data'])) {
                $discountGprData[$area]['subtotal'] = [
                    'col11' => $col11,
                    'col21' => $col21,
                    'col31' => $col31,
                    'col41' => $col41,
                    'col51' => $col51,
                ];
            }
        }

        if ($printba && isset($discountGprData[$area]['data'])) {
            $discountGprData['grandtotal'] = [
                'gcol11' => $gcol11,
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
            ];
        }

        return array_filter($discountGprData, fn($item) => is_array($item) && !empty($item['data']));
    }

    // ──────────────────────────────────────────────────────────────────────────
    // upsertJv1ArDetail – O(1) amortised; replaces O(n) linear scan + insert
    // ──────────────────────────────────────────────────────────────────────────

    private function upsertJv1ArDetail(array &$jv1arrdetails, int $yr, float $onlot, float $onplan): void
    {
        foreach ($jv1arrdetails as &$entry) {
            if ((int) $entry['contyear'] === $yr) {
                $entry['onlot']  += $onlot;
                $entry['onplan'] += $onplan;
                return;
            }
        }

        $jv1arrdetails[] = ['contyear' => $yr, 'onlot' => $onlot, 'onplan' => $onplan];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Query helpers (extracted from legacy public methods)
    // ──────────────────────────────────────────────────────────────────────────

    private function getTotalPayType(
        string $brcode,
        string $areaid,
        int    $contyear,
        string $source,
        string $date1,
        string $date2,
        string $paytype
    ): float {
        $result = CRJLotDetail::selectRaw('SUM(principal) as total')
            ->whereIn('headuid', function ($q) use ($brcode, $source, $date1, $date2) {
                $q->select('uid')->from('fin_tbl_crjhead')
                    ->where('brcode', $brcode)->where('orsource', $source)
                    ->whereBetween('ordate', [$date1, $date2]);
            })
            ->where('contractyear', $contyear)->where('orsource', $source)
            ->where('paytype', $paytype)->where('brcode', $brcode)->where('areaid', $areaid)
            ->first();

        return round((float) ($result->total ?? 0), 2);
    }

    private function getTotalDrCr(
        string $brcode,
        int    $yr,
        string $source,
        string $date1,
        string $date2,
        string $paytype
    ): array {
        $totaldr = $totalcr = 0.0;

        $rows = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($q) use ($brcode) {
                $q->select('headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->where('fin_tbl_crjsundries.contractyear', $yr)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $source)
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()
            ->get();

        foreach ($rows as $row) {
            $totaldr += (float) $row->debit;
            $totalcr += (float) $row->credit;
        }

        return [$totaldr, $totalcr];
    }

    private function getTrivantagePlusDrCr(
        string $brcode,
        int    $repyear,
        string $source,
        string $date1,
        string $date2,
        string $paytype
    ): array {
        $totaldr = $totalcr = 0.0;

        $rows = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($q) use ($brcode) {
                $q->select('fin_tbl_crjlot_detail.headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage gold')
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.contractyear', $repyear)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $source)
            ->where('fin_tbl_crjsundries.remarks', '<>', '')
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->whereNotNull('fin_tbl_crjsundries.remarks')
            ->distinct()
            ->get();

        foreach ($rows as $row) {
            $totaldr += round((float) $row->debit,  2);
            $totalcr += round((float) $row->credit, 2);
        }

        return [$totaldr, $totalcr];
    }
}
