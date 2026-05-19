<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Services\Finance\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CRJPrinting1Ctrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // -------------------------------------------------------------------------
    // Entry point Ã¢â‚¬â€œ POST (params moved from URL to request body)
    // -------------------------------------------------------------------------

    public function CRJPrinting1(Request $request): Response
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date',
            'end_period'   => 'required|date',
        ]);

        $companyCode = trim($validated['company_code']);
        $brcode      = trim($validated['brcode']);
        $date1       = $validated['start_period'];
        $date2       = $validated['end_period'];
        $jvno        = date('Y-m', strtotime($date1));
        $repyear     = (int) date('Y', strtotime($date2));
        $period      = date('Y-m', strtotime($date1));

        // Layer 3 â€” serve cached PDF directly (no DB calls)
        $cachedPdfPath = $this->cache->getPdfPath($brcode, $companyCode, 'crjprint1', $date1, $date2);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 â€” serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $this->cache->getViewData($brcode, $companyCode, 'crjprint1', $date1, $date2);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('crj_' . $date1 . '.pdf');
        }

        // Accumulated totals across all areas / OR-sources
        $totals = [
            'gprlot'   => 0.0,
            'gprplan'  => 0.0,
            'output'   => 0.0,
            'discount' => 0.0,
            'vat_disc' => 0.0,
            'vat_plan' => 0.0,
        ];

        if (!$this->hasCrjHeadRecords($brcode, $date1, $date2)) {
            return response()->json(['message' => 'No records found'], 400);
        }

        // Build COA keyed by acctcode for O(1) look-up (was O(n) per entry)
        $coaTemplate = $this->buildChartOfAccountsMap($brcode, $date1, $date2);

        $areaGprRecords = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('bookcode', '<>', $brcode)
            ->where('areaname', '<>', '')
            ->where('areaid', '<>', '')
            ->where('brcode', $brcode)
            ->orderBy('areaid')
            ->distinct()
            ->get();

        if ($areaGprRecords->isEmpty()) {
            return response()->json(['message' => 'No AREA GPR records found'], 400);
        }

        $bookcode    = $areaGprRecords->first()->bookcode;
        $branch      = $this->helpers->getBranch($brcode);
        $otherBranch = $this->helpers->getBranch($bookcode);

        $orsourceData = [];

        foreach ($areaGprRecords as $areaRecord) {
            $areaid   = trim($areaRecord->areaid);
            $areaname = trim($areaRecord->areaname);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            // Fresh COA balance map for each area
            $coaMap = array_map(
                fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]),
                $coaTemplate
            );

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntry($row, $brcode, $coaMap);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

            $computationContext = [
                'brcode'   => $brcode,
                'areaid'   => $areaid,
                'date1'    => $date1,
                'date2'    => $date2,
                'repyear'  => $repyear,
                'jvno'     => $jvno,
            ];

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $context  = array_merge($computationContext, ['dis_source' => $source]);
                $contyear = 0;

                $orSourceResult = $this->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->buildBookEntries($crjEntries, $source, $coaMap);

                if ($companyCode !== 'xxx') {
                    $lots     = $this->lotGrossProfitComputation($context, $totals['gprlot'], $totals['output'], $contyear);
                    $planPlus = $this->planAndPlusGrossProfitComputation($context, $contyear, $totals['vat_plan'], $totals['output'], $totals['gprplan']);
                } else {
                    $lots     = [];
                    $planPlus = [];
                }

                $discount = $this->discountComputation($context, $contyear, $totals['vat_disc'], $totals['discount']);

                $key = $source . '^' . $sourceName;
                $orsourceData[$key] = [
                    'orsource'  => $orSourceResult,
                    'accounts'  => $bookEntries,
                    'lots'      => $lots,
                    'plan_plus' => $planPlus,
                    'discount'  => $discount,
                ];
            }
        }

        try {
            DB::beginTransaction();

            CRJjvEntry::where('brcode', $brcode)
                ->where('bookcode', '<>', $brcode)
                ->where('expansion', 0)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->delete();

            $jvInfo = $this->buildJvEntries($jvno, $totals);
            ksort($jvInfo);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error in computation: ' . $e->getMessage()], 500);
        }

        $header = [
            'jvno'              => $jvno,
            'start_period'      => $date1,
            'end_period'        => $date2,
            'branch_details'    => $branch,
            'other_branch_name' => $otherBranch,
            'title'             => 'CASH RECEIPT JOURNAL',
            'print_name'        => 'CASH RECEIPT JOURNAL - ORIGINAL',
            'covered_period'    => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'draft'             => '',
        ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo, 'breakdown' => []]
        )->setPaper('folio', 'landscape');

        // Store rendered view data (Layer 2) + PDF bytes (Layer 3) for fast re-use
        $viewData = ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo, 'breakdown' => []];
        $this->cache->storeViewData($brcode, $companyCode, 'crjprint1', $date1, $date2, $viewData);
        $this->cache->storePdf($brcode, $companyCode, 'crjprint1', $date1, $date2, $pdf->output());

        return $pdf->stream('crj_' . $date1 . '.pdf');
    }

    // Private helpers data building
    private function hasCrjHeadRecords(string $brcode, string $date1, string $date2): bool
    {
        return CRJHead::whereIn('uid', function ($query) use ($brcode) {
            $query->select('fin_tbl_crjhead_1.uid')
                ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                ->where(function ($q) use ($brcode) {
                    $q->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->where('fin_tbl_crjhead_1.brcode', $brcode);
                    })->orWhere(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_crjhead_1.brcode', $brcode)
                            ->where('fin_tbl_areagpr.expansion', 1);
                    });
                })
                ->distinct();
        })
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->exists();
    }

    // Build chart-of-accounts map keyed by acctcode.
    private function buildChartOfAccountsMap(string $brcode, string $date1, string $date2): array
    {
        $acctcodes = CRJSundries::leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->orderBy('acctcode')
            ->distinct()
            ->pluck('acctcode');

        $map = [];
        foreach ($acctcodes as $code) {
            $name = $this->cache->getLbCoaName($code);
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        $fixed = [
            '100 200-01' => 'CONTRACTS RECEIVABLE LOT',
            '100 200-04' => 'CONTRACTS RECEIVABLE CRYPT',
            '100 200-07' => 'CONTRACTS RECEIVABLE EPI CRYPT',
            '400 200-01' => 'INTEREST INCOME - LOT',
            '400 200-02' => 'INTEREST INCOME - CRYPT',
            '200 500-01' => 'EVAT - OUTPUT TAX',
        ];
        foreach ($fixed as $code => $name) {
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        return $map;
    }

    /**
     * Build one CRJ entry row and accumulate sundry debit/credit into the COA map via O(1) keyed lookup.
     * Fixes the original bug where $newdr/$newcr were computed but never stored back.
     */
    private function buildCrjEntry(object $row, string $brcode, array &$coaMap): array
    {
        $headuid  = $row->uid;
        $orsource = $row->orsource;
        $ornumber = $row->ornumber;
        $orstatus = $row->orstatus;
        $payee    = str_replace('`', "'", ucwords(strtolower($row->payee)));

        $crjHead = CRJHead::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('uid', $headuid)
            ->orderByDesc('ordate')
            ->first();

        $contnumber = trim($crjHead->contractnumber);
        $ordate     = substr($crjHead->ordate, 0, 10);
        $amount     = round((float) $crjHead->amount, 2);
        $cntype     = $this->resolveContractType($contnumber, $brcode);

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
            $principal[] = (float) $lot->principal != 0 ? number_format((float) $lot->principal, 2) : '-';
            $interest[]  = (float) $lot->interest  != 0 ? number_format((float) $lot->interest,  2) : '-';
            $intvat[]    = (float) $lot->vat        != 0 ? number_format((float) $lot->vat,       2) : '-';
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($sundries as $sundry) {
            $code = trim($sundry->acctcode);
            $dr   = round((float) $sundry->debit,  2);
            $cr   = round((float) $sundry->credit, 2);
            $vat  = round((float) $sundry->vat,    2);

            $acctcodes[] = $code;
            $debits[]    = $dr  != 0 ? number_format($dr,  2) : '-';
            $credits[]   = $cr  != 0 ? number_format($cr,  2) : '-';
            $sunvats[]   = $vat != 0 ? number_format($vat, 2) : '-';

            // O(1) COA accumulation via keyed map
            if (isset($coaMap[$code])) {
                $coaMap[$code]['debit']  += $dr;
                $coaMap[$code]['credit'] += $cr;
            }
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
            'acctcode'  => $acctcodes,
            'debit'     => $debits,
            'credit'    => $credits,
            'orstatus'  => $orstatus,
            'intvat'    => $intvat,
            'sunvat'    => $sunvats,
            'cntype'    => $cntype,
        ];
    }

    /**
     * Determine if a contract is EPI (checks SJHead, then IARS tLots fallback).
     * Matches legacy crjprint1.php lines 110Ã¢â‚¬â€œ118.
     */
    private function resolveContractType(string $contnumber, string $brcode): string
    {
        $epi = SJHead::select('epi')
            ->where('contno', $contnumber)
            ->where('brcode', $brcode)
            ->where('epi', 1)
            ->first();

        if ($epi) {
            return 'epi';
        }

        if ($brcode !== '018') {
            $db1 = 'IARS_' . $brcode;
            $lot = DB::table("{$db1}.dbo.tLots")
                ->where('ContractNumber', $contnumber)
                ->where('BrCode', $brcode)
                ->where('epiTag', 1)
                ->select('epiTag')
                ->first();

            if ($lot) {
                return 'epi';
            }
        }

        return '';
    }

    /**
     * Build OR-source detail rows with running totals for a given source.
     */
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
                $evat += $this->parseFormattedAmount($v);
            }
            foreach ($entry['sunvat'] as $v) {
                $evat += $this->parseFormattedAmount($v);
            }
            $totalEvat += $evat;

            $contnumPrint = trim($entry['orstatus']) === 'CANCELLED'
                ? $entry['orstatus']
                : $entry['contnum'];

            $rows[] = [
                'ordate'   => $entry['ordate'],
                'ornum'    => $entry['ornum'],
                'contnum'  => $contnumPrint,
                'payee'    => $entry['payee'],
                'paytype'  => $entry['paytype'],
                'principal' => $entry['principal'],
                'intvat'   => $entry['interest'],
                'acctcode' => $entry['acctcode'],
                'debit'    => $entry['debit'],
                'credit'   => $entry['credit'],
                'evat'     => $evat != 0.0 ? number_format($evat, 2) : '-',
            ];

            foreach ($entry['principal'] as $v) {
                $detailPri += $this->parseFormattedAmount($v);
            }
            foreach ($entry['interest'] as $v) {
                $detailInt += $this->parseFormattedAmount($v);
            }
            foreach ($entry['debit'] as $v) {
                $detailDr += $this->parseFormattedAmount($v);
            }
            foreach ($entry['credit'] as $v) {
                $detailCr += $this->parseFormattedAmount($v);
            }
        }

        return [
            'data'    => $rows,
            'summary' => [
                'principal' => $this->formatOrDash($detailPri),
                'interest'  => $this->formatOrDash($detailInt),
                'debit'     => $this->formatOrDash($detailDr),
                'credit'    => $this->formatOrDash($detailCr),
                'evat'      => $this->formatOrDash($totalEvat),
            ],
        ];
    }

    /**
     * Build book-entries (COA) block for a given source.
     * Complexity reduced from O(entries Ãƒâ€” coa_size) to O(entries) via keyed map.
     */
    private function buildBookEntries(array $crjEntries, string $source, array &$coaMap): array
    {
        $sumPrin      = 0.0;
        $sumCrypt     = 0.0;
        $sumInte      = 0.0;
        $sumInteCrypt = 0.0;
        $sumVat       = 0.0;
        $sumDr        = 0.0;
        $sumCr        = 0.0;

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

            $cntype = $suma['cntype'];

            foreach ($suma['principal'] as $v) {
                $amt = $this->parseFormattedAmount($v);
                $cntype === 'epi' ? ($sumCrypt += $amt) : ($sumPrin += $amt);
                $sumCr += $amt;
            }

            foreach ($suma['interest'] as $v) {
                $amt = $this->parseFormattedAmount($v);
                $cntype === 'epi' ? ($sumInteCrypt += $amt) : ($sumInte += $amt);
                $sumCr += $amt;
            }

            foreach ($suma['intvat'] as $v) {
                $amt = $this->parseFormattedAmount($v);
                $cntype === 'epi' ? ($sumInteCrypt -= $amt) : ($sumInte -= $amt);
                $sumVat += $amt;
            }

            foreach (array_keys($suma['acctcode']) as $h) {
                $code = trim($suma['acctcode'][$h]);
                $dr   = $this->parseFormattedAmount($suma['debit'][$h]);
                $cr   = $this->parseFormattedAmount($suma['credit'][$h]);
                $vat  = $this->parseFormattedAmount($suma['sunvat'][$h]);

                $sumDr  += $dr;
                $sumCr  += $cr;
                $sumVat += $vat;

                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit']  += $dr;
                    $coaMap[$code]['credit'] += ($cr - $vat);
                }
            }
        }

        $this->assignFixedAccountCredits($coaMap, $sumPrin, $sumCrypt, $sumInte, $sumInteCrypt, $sumVat);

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
                'pdr'      => $this->formatOrDash($dr),
                'pcr'      => $this->formatOrDash($cr),
            ];
        }

        if (empty($accountRows)) {
            return [];
        }

        return [
            'data'    => $accountRows,
            'summary' => [
                'debit'  => $this->formatOrDash($sumDr),
                'credit' => $this->formatOrDash($sumCr),
            ],
        ];
    }

    private function assignFixedAccountCredits(
        array &$coaMap,
        float $sumPrin,
        float $sumCrypt,
        float $sumInte,
        float $sumInteCrypt,
        float $sumVat
    ): void {
        $assignments = [
            '100 200-01' => $sumPrin,
            '100 200-07' => $sumCrypt,
            '400 200-01' => $sumInte,
            '400 200-02' => $sumInteCrypt,
            '200 500-01' => $sumVat,
        ];

        foreach ($assignments as $code => $value) {
            if (isset($coaMap[$code])) {
                $coaMap[$code]['credit'] = $value;
            }
        }
    }

    /**
     * Build JV#1 (GPR realization) and JV#3 (rebate/discount adjustment) entry arrays.
     */
    private function buildJvEntries(string $jvno, array $totals): array
    {
        $jvno1 = $jvno . '-01';
        $jvno2 = $jvno . '-03';

        $jvInfo  = [$jvno1 => [], $jvno2 => []];
        $gprlot  = $totals['gprlot'];
        $gprplan = $totals['gprplan'];
        $output  = $totals['output'];
        $disc    = $totals['discount'];
        $vatDisc = $totals['vat_disc'];
        $vatPlan = $totals['vat_plan'];

        // JV #1 Ã¢â‚¬â€œ Realization of GPR
        if ($gprlot > 0) {
            $jvInfo[$jvno1][] = $this->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT',    $gprlot,  0);
        }
        if ($gprplan > 0) {
            $jvInfo[$jvno1][] = $this->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN',   $gprplan, 0);
        }
        if ($gprlot > 0) {
            $jvInfo[$jvno1][] = $this->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT',    0, $gprlot);
        }
        if ($gprplan > 0) {
            $jvInfo[$jvno1][] = $this->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN',   0, $gprplan);
        }
        if ($gprlot > 0 || $gprplan > 0) {
            $total = $gprlot + $gprplan;
            $jvInfo[$jvno1][] = $this->jvLine('', 'TOTAL', $total, $total);
        }

        // JV #3 Ã¢â‚¬â€œ Adjustment on rebates and discounts
        $ugpLot  = $disc + $vatDisc + $output - $vatPlan;
        $ugpPlan = $vatPlan;

        if ($output > 0 || $disc > 0) {
            if ($ugpLot > 0) {
                $jvInfo[$jvno2][] = $this->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT - LOT',  $ugpLot,  0);
            }
            if ($ugpPlan > 0) {
                $jvInfo[$jvno2][] = $this->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT - PLAN', $ugpPlan, 0);
            }
        }
        if ($disc > 0) {
            $jvInfo[$jvno2][] = $this->jvLine('502 210',    'REBATES AND DISCOUNTS', 0, $disc + $vatDisc);
        }
        if ($output > 0) {
            $jvInfo[$jvno2][] = $this->jvLine('200 500-01', 'EVAT - OUTPUT TAX',     0, $output);
        }
        if ($output > 0 || $disc > 0) {
            $total = $disc + $vatDisc + $output;
            $jvInfo[$jvno2][] = $this->jvLine('', 'TOTAL', $total, $total);
        }

        return $jvInfo;
    }

    private function jvLine(string $acctcode, string $acctname, float $debit, float $credit): array
    {
        return [
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            'debit'    => $this->formatOrDash($debit),
            'credit'   => $this->formatOrDash($credit),
        ];
    }

    // -------------------------------------------------------------------------
    // Gross profit computations (LOT / PLAN+PLUS / DISCOUNT)
    // -------------------------------------------------------------------------

    public function lotGrossProfitComputation(
        array $context,
        float &$totalgprlot,
        float &$totaloutput,
        int   &$contyear
    ): array {
        $brcode     = $context['brcode'];
        $areaid     = $context['areaid'];
        $date1      = $context['date1'];
        $date2      = $context['date2'];
        $repyear    = $context['repyear'];
        $dis_source = $context['dis_source'];

        $lotRows = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjlot_detail.brcode', $brcode)
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->distinct()
            ->get();

        $lotData    = [];
        $prevAreaid = '';
        $area       = '';
        $header     = 0;

        $sub   = array_fill_keys(['col11', 'col21', 'col31', 'col41', 'col51', 'col61', 'col71', 'col81', 'col91', 'col101', 'colx1'], 0.0);
        $grand = array_fill_keys(['gcol11', 'gcol21', 'gcol31', 'gcol41', 'gcol51', 'gcol61', 'gcol71', 'gcol81', 'gcol91', 'gcol101', 'gcolx1'], 0.0);

        foreach ($lotRows as $row) {
            if (trim($row->orsource) !== $dis_source) {
                continue;
            }

            $rowAreaid = trim($row->areaid);
            $areaname  = trim($row->areaname);
            $contyear  = (int) $row->contractyear;

            if ($header > 0 && $prevAreaid !== $rowAreaid) {
                $lotData[$area]['subtotal'] = $this->formatLotSubtotal($sub);
                $area = '';
                $sub  = array_fill_keys(array_keys($sub), 0.0);
            }

            if ($prevAreaid !== $rowAreaid) {
                $prevAreaid = $rowAreaid;
                $area       = $dis_source . ' - ' . $areaname;
            }

            if (!isset($lotData[$area])) {
                $lotData[$area] = ['data' => [], 'subtotal' => []];
            }

            [$gpr, $devcost] = $this->resolveGprAndDevcost($brcode, $rowAreaid, $contyear, $repyear);

            $cash = $this->sumLotDetailPrincipal($brcode, $dis_source, $rowAreaid, $contyear, 'cash',        $date1, $date2);
            $fp   = $this->sumLotDetailPrincipal($brcode, $dis_source, $rowAreaid, $contyear, 'fp',          $date1, $date2);
            $dp   = $this->sumLotDetailPrincipal($brcode, $dis_source, $rowAreaid, $contyear, 'dp',          $date1, $date2);
            $inst = $this->sumLotDetailPrincipal($brcode, $dis_source, $rowAreaid, $contyear, 'installment', $date1, $date2);

            $cashlot     = $this->computeCashLotCount($brcode, $dis_source, $rowAreaid, $contyear, $date1, $date2);
            $cashExtras  = CRJLotDetail::selectRaw('SUM(addlot) as total1, SUM(dedlot) as total2, SUM(newpcf) as total3')
                ->whereIn('headuid', $this->crjHeadUidSubquery($brcode, $dis_source, $date1, $date2))
                ->where('brcode', $brcode)
                ->where('orsource', $dis_source)
                ->where('areaid', $rowAreaid)
                ->where('paytype', 'cash')
                ->where('contractyear', $contyear)
                ->first();

            $addlot = (int) ($cashExtras->total1 ?? 0);
            $dedlot = (int) ($cashExtras->total2 ?? 0);
            $newpcf = (int) ($cashExtras->total3 ?? 0);

            $cashPcf         = $newpcf != 0 ? (float) $newpcf : round($cash * 0.1, 2);
            $cashVat         = $cash - round($cash / 1.12, 2);
            $cashDev         = $devcost * ($cashlot + $addlot - $dedlot);
            $cashNetOfPcfVat = $cash - ($cashPcf + $cashVat);
            $cashGrossProfit = $cashNetOfPcfVat - $cashDev;

            $disc            = $this->computeLotDiscount($brcode, $dis_source, $rowAreaid, $contyear, $date1, $date2);
            $instPcf         = round(($dp + $fp + $inst - $disc) * 0.1, 2);
            $instVat         = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
            $instGrossProfit = round((($dp + $fp + $inst - $disc) - ($instPcf + $instVat)) * $gpr, 2);

            $totalgprlot += $cashGrossProfit + $instGrossProfit;
            $totaloutput += $cashVat + $instVat;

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

            $sub['col11']  += $cash;
            $grand['gcol11']  += $cash;
            $sub['col21']  += $col2;
            $grand['gcol21']  += $col2;
            $sub['col31']  += $cashDev;
            $grand['gcol31']  += $cashDev;
            $sub['col41']  += $cashGrossProfit;
            $grand['gcol41']  += $cashGrossProfit;
            $sub['col51']  += $dp;
            $grand['gcol51']  += $dp;
            $sub['col61']  += $fp;
            $grand['gcol61']  += $fp;
            $sub['col71']  += $inst;
            $grand['gcol71']  += $inst;
            $sub['col81']  += $col8;
            $grand['gcol81']  += $col8;
            $sub['col91']  += $dp + $fp + $inst;
            $grand['gcol91']  += $dp + $fp + $inst;
            $sub['col101'] += $instGrossProfit;
            $grand['gcol101'] += $instGrossProfit;
            $sub['colx1']  += $disc;
            $grand['gcolx1']  += $disc;

            if ($contyear >= 1976) {
                $lotData[$area]['data'][] = [
                    'contyear' => $contyear,
                    'col1'     => $this->formatOrDash($col1),
                    'col2'     => $this->formatOrDash($col2),
                    'col3'     => $this->formatOrDash($col3),
                    'col4'     => $this->formatOrDash($col4),
                    'col5'     => $this->formatOrDash($col5),
                    'col6'     => $this->formatOrDash($col6),
                    'col7'     => $this->formatOrDash($col7),
                    'col9a'    => $this->formatOrDash($col9a),
                    'coldisc'  => $this->formatOrDash($coldisc),
                    'col8'     => $this->formatOrDash($col8),
                    'col9'     => $this->formatOrDash($col9, 4),
                    'col10'    => $this->formatOrDash($col10),
                ];
            }

            $header++;
        }

        if ($area !== '') {
            $lotData[$area]['subtotal'] = $this->formatLotSubtotal($sub);
        }

        $lotData['grand_total'] = $this->formatLotGrandTotal($grand);

        return $lotData;
    }

    public function planAndPlusGrossProfitComputation(
        array $context,
        int   &$contyear,
        float &$totalVatPlan,
        float &$totaloutput,
        float &$totalgprplan
    ): array {
        $brcode     = $context['brcode'];
        $areaid     = $context['areaid'];
        $date1      = $context['date1'];
        $date2      = $context['date2'];
        $repyear    = $context['repyear'];
        $dis_source = $context['dis_source'];

        $planData    = ['data' => [], 'summary' => []];
        $plusData    = ['data' => [], 'summary' => []];
        $currentYear = (int) date('Y');

        $planSub  = array_fill_keys(['col11', 'col21', 'col31', 'col41', 'col51', 'col61', 'col71', 'col81', 'col91', 'col101'], 0.0);
        $plusSub  = array_fill_keys(['col11', 'col21', 'col31', 'col41', 'col51', 'col61', 'col71', 'col81', 'col91', 'col101'], 0.0);
        $grand    = array_fill_keys(['gcol11', 'gcol21', 'gcol31', 'gcol41', 'gcol51', 'gcol61', 'gcol71', 'gcol81', 'gcol91', 'gcol101'], 0.0);

        for ($yr = 1990; $yr <= $currentYear; $yr++) {
            // --- PLAN (TRIVANTAGE) ---
            [$gprTriv] = $this->resolvePlanGpr($brcode, 'TRIVANTAGE', $yr, $repyear, $contyear);
            $planTotals = $this->fetchPlanPaytypeSundryTotals($brcode, $areaid, $dis_source, $yr, 'trivantage', false, $date1, $date2);

            if ($this->hasSundryActivity($planTotals)) {
                $row = $this->computePlanRow($planTotals, $gprTriv, 60.0);
                $totalVatPlan += $row['cashVat'] + $row['instVat'];
                $totaloutput  += $row['cashVat'] + $row['instVat'];
                $totalgprplan += $row['cashProfit'] >= 0
                    ? $row['cashProfit'] + $row['instProfit']
                    : $row['instProfit'];

                $this->accumulatePlanSubtotals($planSub, $grand, $row);

                if ($yr >= 1976) {
                    $planData['data'][] = $this->formatPlanRow($yr, $row);
                }
            }

            // --- PLUS (TRIVANTAGE PLUS) ---
            [$gprPlus] = $this->resolvePlanGpr($brcode, 'TRIVANTAGE PLUS', $yr, $repyear, $contyear);
            $plusTotals = $this->fetchPlanPaytypeSundryTotals($brcode, $areaid, $dis_source, $yr, 'trivantage', true, $date1, $date2);

            if ($this->hasSundryActivity($plusTotals)) {
                $row = $this->computePlanRow($plusTotals, $gprPlus, 60.0);
                $totalVatPlan += $row['cashVat'] + $row['instVat'];
                $totaloutput  += $row['cashVat'] + $row['instVat'];
                $totalgprplan += $row['cashProfit'] >= 0
                    ? $row['cashProfit'] + $row['instProfit']
                    : $row['instProfit'];

                $this->accumulatePlanSubtotals($plusSub, $grand, $row);

                if ($yr >= 1976) {
                    $plusData['data'][] = $this->formatPlanRow($yr, $row);
                }
            }
        }

        if (!empty($planData['data'])) {
            $planData['subtotal'] = $planSub;
        }
        if (!empty($plusData['data'])) {
            $plusData['subtotal'] = $plusSub;
        }

        if (empty($planData['data']) || empty($plusData['data'])) {
            return [];
        }

        $planPlusData = ['grandtotal' => $grand];
        $planPlusData[] = ['plan' => $planData, 'plus' => $plusData];

        return $planPlusData;
    }

    public function discountComputation(
        array $context,
        int   &$contyear,
        float &$totalVatDisc,
        float &$totaldiscount
    ): array {
        $brcode     = $context['brcode'];
        $areaid     = $context['areaid'];
        $date1      = $context['date1'];
        $date2      = $context['date2'];
        $repyear    = $context['repyear'];
        $dis_source = $context['dis_source'];

        $discountRows = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereIn('fin_tbl_crjlot_detail.areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $discountData = ['grand_total' => []];
        $prevAreaid   = '';
        $area         = '';
        $header       = 0;
        $hasPrinted   = false;

        $sub   = array_fill_keys(['col11', 'col21', 'col31', 'col41', 'col51'], 0.0);
        $grand = array_fill_keys(['gcol11', 'gcol21', 'gcol31', 'gcol41', 'gcol51'], 0.0);

        foreach ($discountRows as $row) {
            if (trim($row->orsource) !== $dis_source) {
                continue;
            }

            $rowAreaid = trim($row->areaid);
            $areaname  = trim($row->areaname);
            $contyear  = (int) $row->contractyear;

            if ($header > 0 && $prevAreaid !== $rowAreaid) {
                $discountData[$area]['subtotal'] = $this->formatDiscountSubtotal($sub);
                $sub = array_fill_keys(array_keys($sub), 0.0);
            }

            if ($prevAreaid !== $rowAreaid) {
                $prevAreaid = $rowAreaid;
                $area       = $rowAreaid . ' - ' . $areaname;
            }

            if (!isset($discountData[$area])) {
                $discountData[$area] = ['data' => [], 'subtotal' => []];
            }

            [$gpr] = $this->resolveGprAndDevcost($brcode, $rowAreaid, $contyear, $repyear);

            $discyear = $this->computeDiscountAmount($brcode, $dis_source, $rowAreaid, $contyear, $date1, $date2);

            if ($discyear != 0.0) {
                $hasPrinted = true;

                $discPcf         = round($discyear * 0.1, 2);
                $discVat         = $discyear - round($discyear / 1.12, 2);
                $discNetOfPcfVat = $discyear - ($discPcf + $discVat);
                $discGpr         = round($discNetOfPcfVat * $gpr, 2);
                $discNetDisc     = $discyear - $discGpr - $discVat;

                $totalVatDisc  += $discVat;
                $totaldiscount += $discGpr;

                $col1 = round($discyear, 2);
                $col2 = round($discPcf + $discVat, 2);
                $col3 = round($discNetOfPcfVat, 2);
                $col4 = round($gpr, 4);
                $col5 = round($discGpr, 2);
                $col6 = round($discNetDisc, 2);

                $sub['col11'] += $discyear;
                $grand['gcol11'] += $discyear;
                $sub['col21'] += $col2;
                $grand['gcol21'] += $col2;
                $sub['col31'] += $discNetOfPcfVat;
                $grand['gcol31'] += $discNetOfPcfVat;
                $sub['col41'] += $discGpr;
                $grand['gcol41'] += $discGpr;
                $sub['col51'] += $discNetDisc;
                $grand['gcol51'] += $discNetDisc;

                $discountData[$area]['data'][] = [
                    'contyear' => $contyear,
                    'col1'     => $this->formatOrDash($col1),
                    'col2'     => $this->formatOrDash($col2),
                    'col3'     => $this->formatOrDash($col3),
                    'col4'     => $this->formatOrDash($col4, 4),
                    'col5'     => $this->formatOrDash($col5),
                    'col6'     => $this->formatOrDash($col6),
                ];

                $header++;
            }
        }

        if ($hasPrinted) {
            $discountData[$area]['subtotal'] = $this->formatDiscountSubtotal($sub);
            $discountData['grand_total']     = $this->formatDiscountGrandTotal($grand);
        }

        return $discountData;
    }

    // -------------------------------------------------------------------------
    // Shared computation helpers
    // -------------------------------------------------------------------------

    private function resolveGprAndDevcost(string $brcode, string $areaid, int $contyear, int $repyear): array
    {
        $gpr     = 0.5;
        $devcost = 3000.0;

        $record = areaGPR::where('brcode', $brcode)
            ->where('nyear', $contyear)
            ->where('areaid', $areaid)
            ->first();

        if ($record) {
            $gpr     = round((float) $record->gpr,     4);
            $devcost = round((float) $record->devcost,  2);
        }

        if ($repyear >= 2017 && $contyear == $repyear) {
            $prev = areaGPR::where('brcode', $brcode)
                ->where('nyear', $contyear - 1)
                ->where('areaid', $areaid)
                ->first();

            if ($prev) {
                $gpr     = round((float) $prev->gpr,     4);
                $devcost = round((float) $prev->devcost,  2);
            }
        }

        return [$gpr, $devcost];
    }

    private function resolvePlanGpr(string $brcode, string $areaname, int $yr, int $repyear, int $contyear): array
    {
        $gpr     = 0.5;
        $devcost = 3000.0;

        $record = areaGPR::where('brcode', $brcode)
            ->where('areaname', $areaname)
            ->where('nyear', $yr)
            ->first();

        if ($record) {
            $gpr     = round((float) $record->gpr,     4);
            $devcost = round((float) $record->devcost,  2);
        }

        if ($repyear >= 2017 && $contyear == $repyear) {
            $prev = areaGPR::where('brcode', $brcode)
                ->where('areaname', $areaname)
                ->where('nyear', $yr - 1)
                ->first();

            if ($prev) {
                $gpr     = round((float) $prev->gpr,     4);
                $devcost = round((float) $prev->devcost,  2);
            }
        }

        return [$gpr, $devcost];
    }

    private function sumLotDetailPrincipal(
        string $brcode,
        string $orsrc,
        string $areaid,
        int $contyear,
        string $paytype,
        string $date1,
        string $date2
    ): float {
        $result = CRJLotDetail::selectRaw('SUM(principal) as total')
            ->whereIn('headuid', $this->crjHeadUidSubquery($brcode, $orsrc, $date1, $date2))
            ->where('brcode', $brcode)
            ->where('orsource', $orsrc)
            ->where('areaid', $areaid)
            ->where('paytype', $paytype)
            ->where('contractyear', $contyear)
            ->first();

        return round((float) ($result->total ?? 0), 2);
    }

    private function computeCashLotCount(
        string $brcode,
        string $orsrc,
        string $areaid,
        int $contyear,
        string $date1,
        string $date2
    ): int {
        $rows = CRJLotDetail::select('lotid', 'lotprice', 'principal')
            ->whereIn('headuid', $this->crjHeadUidSubquery($brcode, $orsrc, $date1, $date2))
            ->where('brcode', $brcode)
            ->where('orsource', $orsrc)
            ->where('areaid', $areaid)
            ->where('paytype', 'cash')
            ->where('contractyear', $contyear)
            ->get();

        $cashlot = 0;
        foreach ($rows as $lot) {
            $parts = explode('-', $lot->lotid);
            if (count($parts) > 3) {
                $pernolots = (int) $parts[3] - (int) $parts[2] + 1;
                $perlot50  = round((float) $lot->lotprice * 0.775, 2);
                $perdisc   = round((float) $lot->principal / $pernolots, 2);
                $perprin   = round((float) $lot->principal, 2);

                if ($perdisc < $perlot50) {
                    $lotPrice1 = round((float) $lot->lotprice, 2) - 15000;
                    for ($i = 1; $i <= $pernolots; $i++) {
                        if ($perprin >= $lotPrice1 * $i && $perprin <= round((float) $lot->lotprice, 2) * $i) {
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

        return $cashlot;
    }

    private function computeLotDiscount(
        string $brcode,
        string $orsrc,
        string $areaid,
        int $contyear,
        string $date1,
        string $date2
    ): float {
        $sundryRows = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
            ->whereIn('headuid', $this->crjHeadUidSubquery($brcode, $orsrc, $date1, $date2))
            ->where('brcode', $brcode)
            ->where('acctcode', '502 210')
            ->where('orsource', $orsrc)
            ->get();

        $disc = 0.0;
        foreach ($sundryRows as $sundry) {
            $detail = CRJLotDetail::select('areaid', 'contractyear')
                ->where('orsource', $sundry->orsource)
                ->where('ornumber', $sundry->ornumber)
                ->first();

            if (
                $detail
                && trim($detail->areaid) === trim($areaid)
                && (int) $detail->contractyear === $contyear
            ) {
                $disc += round((float) ($sundry->debit  ?? 0), 2)
                    - round((float) ($sundry->credit ?? 0), 2);
            }
        }

        return $disc;
    }

    /** Same lookup logic as computeLotDiscount; used in discountComputation context. */
    private function computeDiscountAmount(
        string $brcode,
        string $orsrc,
        string $areaid,
        int $contyear,
        string $date1,
        string $date2
    ): float {
        return $this->computeLotDiscount($brcode, $orsrc, $areaid, $contyear, $date1, $date2);
    }

    /**
     * Fetch per-paytype sundry debit/credit totals for PLAN or PLUS computation.
     * Consolidates 8 near-identical query blocks (4 paytypes Ãƒâ€” 2 methods) into one.
     * Complexity: O(4 queries) instead of O(8) Ã¢â‚¬â€œ one query set per call.
     *
     * @return array{dr1:float,cr1:float,dr2:float,cr2:float,dr3:float,cr3:float,dr4:float,cr4:float}
     */
    private function fetchPlanPaytypeSundryTotals(
        string $brcode,
        string $areaid,
        string $disSource,
        int    $yr,
        string $remarksValue,
        bool   $invertRemarks,
        string $date1,
        string $date2
    ): array {
        $paytypes = ['cash', 'dp', 'fp', 'installment'];
        $result   = [];
        $idx      = 1;

        foreach ($paytypes as $paytype) {
            $query = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                ->where('fin_tbl_crjsundries.orsource', $disSource)
                ->where('fin_tbl_crjsundries.contractyear', $yr)
                ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                ->where('fin_tbl_crjlot_detail.paytype', $paytype)
                ->where('fin_tbl_crjsundries.brcode', $brcode)
                ->distinct();

            if ($invertRemarks) {
                // PLUS: remarks is NOT 'trivantage' and IS set
                $query->where('fin_tbl_crjsundries.remarks', '<>', $remarksValue)
                    ->where('fin_tbl_crjsundries.remarks', '<>', '')
                    ->whereNotNull('fin_tbl_crjsundries.remarks');
            } else {
                // PLAN: remarks = 'trivantage'
                $query->where('fin_tbl_crjsundries.remarks', $remarksValue);
            }

            $dr = 0.0;
            $cr = 0.0;
            foreach ($query->get() as $r) {
                $dr += round((float) $r->debit,  2);
                $cr += round((float) $r->credit, 2);
            }

            $result["dr{$idx}"] = $dr;
            $result["cr{$idx}"] = $cr;
            $idx++;
        }

        return $result;
    }

    private function hasSundryActivity(array $totals): bool
    {
        foreach ($totals as $v) {
            if ($v != 0.0) {
                return true;
            }
        }
        return false;
    }

    private function computePlanRow(array $t, float $gpr, float $cashCost): array
    {
        $cashNet    = $t['cr1'] - $t['dr1'];
        $cashVat    = $cashNet - round($cashNet / 1.12, 2);
        $cashProfit = $cashNet - ($cashVat + ($cashNet > 0 ? $cashCost : 0));

        $instNet    = ($t['cr2'] - $t['dr2']) + ($t['cr3'] - $t['dr3']) + ($t['cr4'] - $t['dr4']);
        $instVat    = $instNet - round($instNet / 1.12, 2);
        $instProfit = round(($instNet - $instVat) * $gpr, 2);

        return compact('cashNet', 'cashVat', 'cashProfit', 'cashCost', 'instNet', 'instVat', 'instProfit', 'gpr', 't');
    }

    private function accumulatePlanSubtotals(array &$sub, array &$grand, array $row): void
    {
        $t                      = $row['t'];
        $cashNet                = $t['cr1'] - $t['dr1'];
        $instNet                = ($t['cr2'] - $t['dr2']) + ($t['cr3'] - $t['dr3']) + ($t['cr4'] - $t['dr4']);

        $sub['col11']           += $cashNet;
        $grand['gcol11']        += $cashNet;
        $sub['col21']           += $row['cashVat'];
        $grand['gcol21']        += $row['cashVat'];
        if ($cashNet > 0) {
            $sub['col31']       += $row['cashCost'];
            $grand['gcol31']    += $row['cashCost'];
            $sub['col41']       += $row['cashProfit'];
            $grand['gcol41']    += $row['cashProfit'];
        }
        $sub['col51']           += ($t['cr2'] - $t['dr2']);
        $grand['gcol51']        += ($t['cr2'] - $t['dr2']);
        $sub['col61']           += ($t['cr3'] - $t['dr3']);
        $grand['gcol61']        += ($t['cr3'] - $t['dr3']);
        $sub['col71']           += ($t['cr4'] - $t['dr4']);
        $grand['gcol71']        += ($t['cr4'] - $t['dr4']);
        $sub['col81']           += $instNet;
        $grand['gcol81']        += $instNet;
        $sub['col91']           += $row['instVat'];
        $grand['gcol91']        += $row['instVat'];
        $sub['col101']          += $row['instProfit'];
        $grand['gcol101']       += $row['instProfit'];
    }

    private function formatPlanRow(int $yr, array $row): array
    {
        $t       = $row['t'];
        $cashNet = $t['cr1'] - $t['dr1'];
        $instNet = ($t['cr2'] - $t['dr2']) + ($t['cr3'] - $t['dr3']) + ($t['cr4'] - $t['dr4']);

        return [
            'yr'   => $yr,
            'col1' => round($cashNet, 2),
            'col2' => round($row['cashVat'], 2),
            'col3' => $cashNet > 0 ? round($row['cashCost'],  2) : 0,
            'col4' => $cashNet > 0 ? round($row['cashProfit'], 2) : 0,
            'col5' => round($t['cr2'] - $t['dr2'], 2),
            'col6' => round($t['cr3'] - $t['dr3'], 2),
            'col7' => round($t['cr4'] - $t['dr4'], 2),
            'col7a' => round($instNet, 2),
            'col8' => round($row['instVat'], 2),
            'col9' => round($row['gpr'], 4),
            'col10' => round($row['instProfit'], 2),
        ];
    }

    // -------------------------------------------------------------------------
    // Formatting helpers
    // -------------------------------------------------------------------------

    private function formatOrDash(float $value, int $decimals = 2): string
    {
        return $value != 0 ? number_format($value, $decimals) : '-';
    }

    private function parseFormattedAmount(string $value): float
    {
        if ($value === '-') {
            return 0.0;
        }
        return round((float) str_replace(',', '', $value), 2);
    }

    private function formatLotSubtotal(array $sub): array
    {
        return [
            'col11'  => $this->formatOrDash($sub['col11']),
            'col21'  => $this->formatOrDash($sub['col21']),
            'col31'  => $this->formatOrDash($sub['col31']),
            'col41'  => $this->formatOrDash($sub['col41']),
            'col51'  => $this->formatOrDash($sub['col51']),
            'col61'  => $this->formatOrDash($sub['col61']),
            'col71'  => $this->formatOrDash($sub['col71']),
            'col81'  => $this->formatOrDash($sub['col81']),
            'col91'  => $this->formatOrDash($sub['col91']),
            'col101' => $this->formatOrDash($sub['col101']),
            'colx1'  => $this->formatOrDash($sub['colx1']),
        ];
    }

    private function formatLotGrandTotal(array $grand): array
    {
        return [
            'gcol11'  => $this->formatOrDash($grand['gcol11']),
            'gcol21'  => $this->formatOrDash($grand['gcol21']),
            'gcol31'  => $this->formatOrDash($grand['gcol31']),
            'gcol41'  => $this->formatOrDash($grand['gcol41']),
            'gcol51'  => $this->formatOrDash($grand['gcol51']),
            'gcol61'  => $this->formatOrDash($grand['gcol61']),
            'gcol71'  => $this->formatOrDash($grand['gcol71']),
            'gcol81'  => $this->formatOrDash($grand['gcol81']),
            'gcol91'  => $this->formatOrDash($grand['gcol91']),
            'gcol101' => $this->formatOrDash($grand['gcol101']),
            'gcolx1'  => $this->formatOrDash($grand['gcolx1']),
        ];
    }

    private function formatDiscountSubtotal(array $sub): array
    {
        return [
            'col11' => $this->formatOrDash($sub['col11']),
            'col21' => $this->formatOrDash($sub['col21']),
            'col31' => $this->formatOrDash($sub['col31']),
            'col41' => $this->formatOrDash($sub['col41']),
            'col51' => $this->formatOrDash($sub['col51']),
        ];
    }

    private function formatDiscountGrandTotal(array $grand): array
    {
        return [
            'gcol11' => $this->formatOrDash($grand['gcol11']),
            'gcol21' => $this->formatOrDash($grand['gcol21']),
            'gcol31' => $this->formatOrDash($grand['gcol31']),
            'gcol41' => $this->formatOrDash($grand['gcol41']),
            'gcol51' => $this->formatOrDash($grand['gcol51']),
        ];
    }

    /**
     * Reusable subquery closure for filtering by CRJ head UIDs within a date range.
     */
    private function crjHeadUidSubquery(string $brcode, string $orsrc, string $date1, string $date2): \Closure
    {
        return function ($query) use ($brcode, $orsrc, $date1, $date2) {
            $query->select('uid')
                ->from('fin_tbl_crjhead')
                ->where('brcode', $brcode)
                ->where('orsource', $orsrc)
                ->whereBetween('ordate', [$date1, $date2]);
        };
    }
}
