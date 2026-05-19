<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Services\Finance\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting2Ctrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // Entry point – POST (params moved from URL to request body)

    public function CRJPrinting2(Request $request)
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

        $totals = [
            'gprlot'   => 0.0,
            'gprplan'  => 0.0,
            'output'   => 0.0,
            'discount' => 0.0,
            'vat_disc' => 0.0,
            'vat_plan' => 0.0,
        ];

        if (!$this->hasNonExpansionRecords($brcode, $date1, $date2)) {
            return response()->json(['message' => 'Cash Receipt Journal is not found.'], 404);
        }

        // Layer 3 — serve cached PDF directly (no DB calls)
        $cachedPdfPath = $this->cache->getPdfPath($brcode, $companyCode, 'crjprint2', $date1, $date2);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $this->cache->getViewData($brcode, $companyCode, 'crjprint2', $date1, $date2);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('CRJ-LOTS_' . $date2 . '.pdf');
        }

        $coaTemplate = $this->buildChartOfAccountsMap($brcode, $date1, $date2);

        if (empty($coaTemplate)) {
            return response()->json(['message' => 'Account Codes is not found.'], 404);
        }

        $expansionAreas = areaGPR::select('areaid', 'areaname', 'bookcode')
            ->where('brcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->get();

        if ($expansionAreas->isEmpty()) {
            return response()->json(['message' => 'Area Gross Profit is not found.'], 404);
        }

        $bookcode      = $expansionAreas->first()->bookcode;
        $branchDetails = $this->helpers->getBranch($brcode);
        $orsourceData  = [];
        $jv1Info       = [];
        $jv3Info       = [];

        // Mirror legacy crjprint2.php: process each expansion area independently,
        // with the OR-source printing loop nested inside the area loop.
        foreach ($expansionAreas as $areaRecord) {
            $areaid   = trim($areaRecord->areaid);
            $contyear = (int) date('Y');

            $crjRows = CRJHead::select('uid', 'orsource', 'ornumber', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            // Fresh COA balance map per area (keyed by acctcode for O(1) accumulation)
            $coaMap = array_map(
                fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]),
                $coaTemplate
            );

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntry($row, $brcode, $coaMap);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->buildBookEntries($crjEntries, $source, $coaMap);

                $gpc = [];

                if ($companyCode !== 'xxx') {
                    $lotData  = [];
                    $planData = ['data' => [], 'summary' => []];
                    $plusData = ['data' => [], 'summary' => []];
                    $discountData = [];

                    $this->helpers->grossProfitComputationLot(
                        $brcode,
                        $areaid,
                        $date1,
                        $date2,
                        $source,
                        $repyear,
                        $lotData,
                        $totals['gprlot'],
                        $totals['output']
                    );
                    $this->helpers->grossProfitComputationPlan(
                        $brcode,
                        $repyear,
                        $contyear,
                        $date1,
                        $date2,
                        $areaid,
                        $source,
                        $planData,
                        $totals['output'],
                        $totals['gprplan'],
                        $totals['vat_plan']
                    );
                    $this->helpers->groosProfitComputationPlus(
                        $brcode,
                        $areaid,
                        $repyear,
                        $contyear,
                        $source,
                        $date1,
                        $date2,
                        $plusData,
                        $planData
                    );
                    $this->helpers->getDiscount(
                        $brcode,
                        $areaid,
                        $date1,
                        $date2,
                        $repyear,
                        $contyear,
                        $totals['vat_disc'],
                        $totals['discount'],
                        $source,
                        $discountData
                    );

                    $gpc = ['lots' => $lotData];
                    if (!empty($planData['data'])) {
                        $gpc[] = ['plan' => $planData];
                    }
                    if (!empty($plusData['data'])) {
                        $gpc[] = ['plus' => $plusData];
                    }
                }

                $key = $source . '^' . $sourceName;
                $orsourceData[$key] = [
                    'orsource' => $orSourceResult,
                    'accounts' => $bookEntries,
                    'gpc'      => $gpc,
                ];
            }
        }

        // Persist JV entries once with final accumulated totals (matches legacy end-of-script behavior)
        $this->persistJvEntries($brcode, $bookcode, $date1, $date2, $jvno, $totals, $jv1Info, $jv3Info);

        $jvInfo = [
            $jvno . '-1' => $jv1Info,
            $jvno . '-3' => $jv3Info,
        ];

        $header = [
            'draft'          => '',
            'title'          => 'CASH RECEIPT JOURNAL',
            'print_name'     => 'CASH RECEIPT JOURNAL',
            'branch_details' => $branchDetails['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
        ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo]
        )->setPaper('folio', 'landscape');

        // Store rendered view data (Layer 2) + PDF bytes (Layer 3) for fast re-use
        $viewData = ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo];
        $this->cache->storeViewData($brcode, $companyCode, 'crjprint2', $date1, $date2, $viewData);
        $this->cache->storePdf($brcode, $companyCode, 'crjprint2', $date1, $date2, $pdf->output());

        return $pdf->stream('CRJ-LOTS_' . $date2 . '.pdf');
    }

    // -------------------------------------------------------------------------
    // Record existence guard (mirrors legacy crjprint2.php first SQL)
    // -------------------------------------------------------------------------

    private function hasNonExpansionRecords(string $brcode, string $date1, string $date2): bool
    {
        return CRJHead::whereNotIn('uid', function ($query) use ($brcode) {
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

    // -------------------------------------------------------------------------
    // COA map keyed by acctcode for O(1) lookup
    // -------------------------------------------------------------------------

    private function buildChartOfAccountsMap(string $brcode, string $date1, string $date2): array
    {
        $rows = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $code = $row->acctcode;
            $name = is_null($row->acctname)
                ? ''
                : trim(str_replace(['Ñ', '/', "'"], ['N', '|', '`'], $row->acctname));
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

    // -------------------------------------------------------------------------
    // CRJ entry builder – O(1) COA accumulation via keyed map
    // -------------------------------------------------------------------------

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

        $contnumber = trim($crjHead->contractnumber ?? '');
        $ordate     = !empty($crjHead->ordate) ? date('Y-m-d', strtotime($crjHead->ordate)) : '';
        $amount     = round((float) ($crjHead->amount ?? 0), 2);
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
            $principal[] = (float) $lot->principal;
            $interest[]  = (float) $lot->interest;
            $intvat[]    = (float) $lot->vat;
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
            $debits[]    = $dr;
            $credits[]   = $cr;
            $sunvats[]   = $vat;

            // O(1) accumulation – fixes the original O(n²) linear scan and the bug
            // where $newdr/$newcr were computed but never written back to $newcoa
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

        $dbase = 'IARS_' . $brcode;
        $lot   = DB::table("{$dbase}.dbo.tLots")
            ->where('ContractNumber', $contnumber)
            ->where('BrCode', $brcode)
            ->where('epiTag', 1)
            ->first();

        return $lot ? 'epi' : '';
    }

    // -------------------------------------------------------------------------
    // OR-source detail rows with running totals
    // -------------------------------------------------------------------------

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
                'interest'  => $entry['interest'],
                'acctcode'  => $entry['acctcode'],
                'debit'     => $entry['debit'],
                'credit'    => $entry['credit'],
                'evat'      => round($evat, 2),
            ];

            foreach ($entry['principal'] as $v) {
                $detailPri += (float) $v;
            }
            foreach ($entry['interest'] as $v) {
                $detailInt += (float) $v;
            }
            foreach ($entry['debit'] as $v) {
                $detailDr += (float) $v;
            }
            foreach ($entry['credit'] as $v) {
                $detailCr += (float) $v;
            }
        }

        return [
            'data'    => $rows,
            'summary' => [
                'principal' => $detailPri,
                'interest'  => $detailInt,
                'debit'     => $detailDr,
                'credit'    => $detailCr,
                'evat'      => $totalEvat,
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Book entries (COA) block – O(entries) via keyed map
    // -------------------------------------------------------------------------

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
                $amt = (float) $v;
                $cntype === 'epi' ? ($sumCrypt += $amt) : ($sumPrin += $amt);
                $sumCr += $amt;
            }
            foreach ($suma['interest'] as $v) {
                $amt = (float) $v;
                $cntype === 'epi' ? ($sumInteCrypt += $amt) : ($sumInte += $amt);
                $sumCr += $amt;
            }
            foreach ($suma['intvat'] as $v) {
                $amt = (float) $v;
                $cntype === 'epi' ? ($sumInteCrypt -= $amt) : ($sumInte -= $amt);
                $sumVat += $amt;
            }

            foreach (array_keys($suma['acctcode']) as $h) {
                $code = trim($suma['acctcode'][$h]);
                $dr   = (float) $suma['debit'][$h];
                $cr   = (float) $suma['credit'][$h];
                $vat  = (float) $suma['sunvat'][$h];

                $sumDr  += $dr;
                $sumCr  += $cr;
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
                '100 200-07' => $sumCrypt,
                '400 200-01' => $sumInte,
                '400 200-02' => $sumInteCrypt,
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
                'pdr'      => $dr,
                'pcr'      => $cr,
            ];
        }

        if (empty($accountRows)) {
            return [];
        }

        return [
            'data'    => $accountRows,
            'summary' => ['debit' => $sumDr, 'credit' => $sumCr],
        ];
    }

    // -------------------------------------------------------------------------
    // JV persistence – called once after all loops (matches legacy end-of-script)
    // -------------------------------------------------------------------------

    private function persistJvEntries(
        string $brcode,
        string $bookcode,
        string $date1,
        string $date2,
        string $jvno,
        array  $totals,
        array  &$jv1Info,
        array  &$jv3Info
    ): void {
        CRJjvEntry::where('brcode', $brcode)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->delete();

        $rem   = '';
        $jvno1 = $jvno . '-01';
        $jvno3 = $jvno . '-03';
        $jv1   = [];
        $jv3   = [];

        $gprlot  = $totals['gprlot'];
        $gprplan = $totals['gprplan'];
        $output  = $totals['output'];
        $disc    = $totals['discount'];
        $vatDisc = $totals['vat_disc'];
        $vatPlan = $totals['vat_plan'];

        // JV #1 – Realization of GPR
        if ($gprlot > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $gprlot, 0.0, 1, $rem));
            $jv1[] = $this->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $gprlot, 0.0);
        }
        if ($gprplan > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0.0, 1, $rem));
            $jv1[] = $this->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0.0);
        }
        if ($gprlot > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $gprlot, 1, $rem));
            $jv1[] = $this->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $gprlot);
        }
        if ($gprplan > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan, 1, $rem));
            $jv1[] = $this->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan);
        }
        if ($gprlot > 0 || $gprplan > 0) {
            $total   = $gprlot + $gprplan;
            $jv1Info = ['data' => $jv1, 'summary' => ['debit' => $total, 'credit' => $total]];
        }

        // JV #3 – Adjustment on rebates and discounts
        $ugpLot  = $disc + $vatDisc + $output - $vatPlan;
        $ugpPlan = $vatPlan;

        if ($output > 0 || $disc > 0) {
            if ($ugpLot > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0, 1, $vatDisc));
                $jv3[] = $this->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0);
            }
            if ($ugpPlan > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0, 1, $vatDisc));
                $jv3[] = $this->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0);
            }
        }
        if ($disc > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '502 210', 'REBATES AND DISCOUNTS', 0.0, $disc + $vatDisc, 1, $rem));
            $jv3[] = $this->jvLine('502 210', 'REBATES AND DISCOUNTS', 0.0, $disc + $vatDisc);
        }
        if ($output > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '200 500-01', 'EVAT - OUTPUT TAX', 0.0, $output, 1, $rem));
            $jv3[] = $this->jvLine('200 500-01', 'EVAT - OUTPUT TAX', 0.0, $output);
        }
        if ($output > 0 || $disc > 0) {
            $total   = $disc + $vatDisc + $output;
            $jv3Info = ['data' => $jv3, 'summary' => ['debit' => $total, 'credit' => $total]];
        }
    }

    private function jvEntryData(
        string $brcode,
        string $bookcode,
        string $date1,
        string $date2,
        string $jvno,
        string $acctcode,
        string $acctname,
        float  $debit,
        float  $credit,
        int    $expansion,
        mixed  $remarks
    ): array {
        return [
            'brcode'    => $brcode,
            'bookcode'  => $bookcode,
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

    private function jvLine(string $acctcode, string $acctname, float $debit, float $credit): array
    {
        return [
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            'debit'    => $debit,
            'credit'   => $credit,
        ];
    }
}
