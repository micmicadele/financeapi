<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\SJHead;
use App\Services\Finance\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CRJPrintingExpandCtrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    public function CRJPrintingExpand(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date_format:Y-m-d',
            'end_period'   => 'required|date_format:Y-m-d|after_or_equal:start_period',
        ]);

        $brcode         = trim($validated['brcode']);
        $company_code   = trim($validated['company_code']);
        $start_period   = $validated['start_period'];
        $end_period     = $validated['end_period'];
        $repyear        = (int) date('Y', strtotime($end_period));

        if ($brcode !== '002' && $brcode !== '004' && $brcode !== '011') {
            return response()->json(['message' => 'Branch code not eligible for CRJ expansion.'], 400);
        }

        $expansionAreas = $this->checkAreaGprLocalThenHO($brcode);

        if ($expansionAreas->isEmpty()) {
            return response()->json(['message' => 'No data found.'], 404);
        }

        $otherBranchCodes = $expansionAreas
            ->pluck('brcode')
            ->map(fn($v) => trim($v))
            ->unique()
            ->values()
            ->toArray();


        if (!$this->hasExpansionRecords($brcode, $otherBranchCodes, $start_period, $end_period)) {
            return response()->json(['message' => 'No data found.'], 404);
        }

        // Layer 3 — serve cached PDF directly (no DB calls)
        $cachedPdfPath = $this->cache->getPdfPath($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $this->cache->getViewData($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-print',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('CRJ-LOTS_' . $end_period . '.pdf');
        }

        $coaTemplate   = $this->buildChartOfAccountsMap($otherBranchCodes, $start_period, $end_period);
        $branchDetails = $this->helpers->getBranch($brcode);

        $totals = [
            'gprlot'    => 0.0,
            'gprplan'   => 0.0,
            'output'    => 0.0,
            'discount'  => 0.0,
            'vat_disc'  => 0.0,
            'vat_plan'  => 0.0,
        ];

        $orsourceData = [];


        foreach ($expansionAreas as $areaRecord) {
            $otherBranchCode = trim($areaRecord->brcode);
            $areaid          = trim($areaRecord->areaid);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', $otherBranchCode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntry($row, $otherBranchCode, $areaid);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->buildBookEntries($crjEntries, $source, $coaTemplate);

                $gpc = [];

                if ($company_code !== 'xxx') {
                    $contyear     = (int) date('Y');
                    $lotData      = [];
                    $planData     = [];
                    $plusData     = [];
                    $discountData = [];

                    $this->helpers->grossProfitComputationLot(
                        $otherBranchCode,
                        $areaid,
                        $start_period,
                        $end_period,
                        $source,
                        $repyear,
                        $lotData,
                        $totals['gprlot'],
                        $totals['output']
                    );

                    $this->helpers->grossProfitComputationPlan(
                        $otherBranchCode,
                        $repyear,
                        $contyear,
                        $start_period,
                        $end_period,
                        $areaid,
                        $source,
                        $planData,
                        $totals['output'],
                        $totals['gprplan'],
                        $totals['vat_plan']
                    );

                    $this->helpers->groosProfitComputationPlus(
                        $otherBranchCode,
                        $areaid,
                        $repyear,
                        $contyear,
                        $source,
                        $start_period,
                        $end_period,
                        $plusData,
                        $planData
                    );

                    if ($company_code === '001') {
                        $this->helpers->getDiscount(
                            $otherBranchCode,
                            $areaid,
                            $start_period,
                            $end_period,
                            $repyear,
                            $contyear,
                            $totals['vat_disc'],
                            $totals['discount'],
                            $source,
                            $discountData
                        );
                    }

                    $gpc = [
                        'lots' => !empty($lotData['sections'])     ? $lotData      : null,
                        'plan' => !empty($planData['rows'])         ? $planData     : null,
                        'plus' => !empty($plusData['rows'])         ? $plusData     : null,
                        'disc' => !empty($discountData['sections']) ? $discountData : null,
                    ];
                }

                $orsourceData[$source] = [
                    'source_code' => $source,
                    'source_name' => $sourceName,
                    'orsource'    => $orSourceResult,
                    'accounts'    => $bookEntries,
                    'gpc'         => $gpc,
                ];
            }
        }

        $header = [
            'branch_details'    => $branchDetails['branch_name'],
            'branch_address' => $branchDetails['branch_address'],
            'start_period'   => date('F d, Y', strtotime($start_period)),
            'end_period'     => date('F d, Y', strtotime($end_period)),
            'print_name'     => 'CASH RECEIPT JOURNAL - EXPANSION',
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft'          => '',
            'title'          => 'CASH RECEIPT JOURNAL - EXPANSION',
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
        ];

        $viewData = ['header' => $header, 'body' => $orsourceData, 'breakdown' => [], 'jv_info' => []];

        $pdfBytes = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-print',
            $viewData
        )->setPaper('folio', 'landscape')->output();

        $this->cache->storeViewData($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period, $viewData);
        $this->cache->storePdf($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period, $pdfBytes);

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="CRJ-LOTS_' . $end_period . '.pdf"',
        ]);
    }

    // Private helpers

    private function hasExpansionRecords(
        string $brcode,
        array $otherBranchCodes,
        string $date1,
        string $date2
    ): bool {
        return CRJHead::select('uid')
            ->whereNotIn('uid', function ($query) use ($otherBranchCodes, $brcode) {
                $query->select('headuid')
                    ->distinct()
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->whereIn('fin_tbl_crjlot_detail.brcode', $otherBranchCodes)
                    ->where(function ($q) use ($brcode) {
                        $q->where('fin_tbl_areagpr.bookcode', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->whereIn('brcode', $otherBranchCodes)
            ->exists();
    }

    private function buildChartOfAccountsMap(array $otherBranchCodes, string $date1, string $date2): array
    {
        $rows = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('TFINANCE.dbo.lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->whereIn('fin_tbl_crjsundries.brcode', $otherBranchCodes)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $code = $row->acctcode;
            $name = is_null($row->acctname)
                ? ''
                : trim(str_replace(['Ã‘', '/', "'"], ['N', '|', '`'], $row->acctname));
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

    /**
     * Build a single CRJ entry row. Does not mutate the COA map;
     * accumulation is deferred to buildBookEntries per OR source.
     */
    private function buildCrjEntry(object $row, string $brcode, string $areaid): array
    {
        $headuid  = $row->uid;
        $orsource = $row->orsource;
        $ornumber = $row->ornumber;

        $crjHead = CRJHead::select('ordate', 'contractnumber', 'amount')
            ->where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('uid', $headuid)
            ->orderByDesc('ordate')
            ->first();

        $ordate     = $crjHead ? substr($crjHead->ordate, 0, 10) : '';
        $contnumber = $crjHead ? trim($crjHead->contractnumber) : '';
        $amount     = round((float) ($crjHead->amount ?? 0), 2);

        [$lottype] = $this->resolveLotType($contnumber, $brcode, $areaid);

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
            $interest[]  = round((float) $lot->interest,  2);
            $intvat[]    = round((float) $lot->vat,       2);
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($sundries as $sundry) {
            $dr  = round((float) $sundry->debit,  2);
            $cr  = round((float) $sundry->credit, 2);
            $vat = round((float) $sundry->vat,    2);

            $acctcodes[] = trim($sundry->acctcode);
            $debits[]    = $dr  > 0 ? $dr : 0;
            $credits[]   = $cr  > 0 ? $cr : 0;
            $sunvats[]   = $vat > 0 ? $vat : 0;
        }

        return [
            'brcode'    => $brcode,
            'orsrc'     => $orsource,
            'ordate'    => $ordate,
            'ornum'     => $ornumber,
            'contnum'   => $contnumber,
            'payee'     => str_replace('`', "'", ucwords(strtolower($row->payee))),
            'amount'    => round($amount, 2),
            'paytype'   => $coltype,
            'principal' => $principal,
            'interest'  => $interest,
            'acctcode'  => $acctcodes,
            'debit'     => $debits,
            'credit'    => $credits,
            'orstatus'  => $row->orstatus,
            'intvat'    => $intvat,
            'sunvat'    => $sunvats,
            'lottype'   => $lottype,
        ];
    }

    private function resolveLotType(string $contnumber, string $brcode, string $areaid): array
    {
        $isEpi = SJHead::where('brcode', $brcode)
            ->where('contno', $contnumber)
            ->where('epi', 1)
            ->exists();

        if ($isEpi) {
            return ['epi', null];
        }

        $db1     = $brcode !== '018' ? 'IARS_' . $brcode : 'IARS';
        $rsltype = DB::table("{$db1}.dbo.tLots")
            ->select('LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->where('AreaId', $areaid)
            ->distinct()
            ->first();

        return [$rsltype ? trim($rsltype->LotType) : 'lot', $rsltype];
    }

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

            // EVAT: lot VAT amounts + sundry VAT amounts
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

            // Zip paytype / principal / interest into one row per payment line
            $paymentLines = [];
            foreach ($entry['paytype'] as $i => $type) {
                $prin = (float) ($entry['principal'][$i] ?? 0);
                $intr = (float) ($entry['interest'][$i]  ?? 0);
                $detailPri += $prin;
                $detailInt += $intr;
                $paymentLines[] = [
                    'type'      => strtoupper($type),
                    'principal' => $this->helpers->formatOrDash($prin),
                    'interest'  => $this->helpers->formatOrDash($intr),
                ];
            }

            // Zip acctcode / debit / credit into one row per sundry line
            $sundryLines = [];
            foreach ($entry['acctcode'] as $i => $code) {
                $dr = (float) ($entry['debit'][$i]  ?? 0);
                $cr = (float) ($entry['credit'][$i] ?? 0);
                $detailDr += $dr;
                $detailCr += $cr;
                $sundryLines[] = [
                    'code'   => $code,
                    'debit'  => $this->helpers->formatOrDash($dr),
                    'credit' => $this->helpers->formatOrDash($cr),
                ];
            }

            $rowCount = max(1, count($paymentLines), count($sundryLines));

            while (count($paymentLines) < $rowCount) $paymentLines[] = null;
            while (count($sundryLines)  < $rowCount) $sundryLines[]  = null;

            $rows[] = [
                'ordate'         => $entry['ordate'],
                'ornum'          => $entry['ornum'],
                'contractnumber' => $contnumPrint,
                'payee'          => $entry['payee'],
                'evat'           => $this->helpers->formatOrDash($evat),
                'row_count'      => $rowCount,
                'payment_lines'  => $paymentLines,
                'sundry_lines'   => $sundryLines,
            ];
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

    /**
     * Build the book-entry (COA) section for a single OR source.
     * Uses a keyed map for O(1) accumulation, replacing the original O(nÂ²) scan.
     * The coaTemplate is copied fresh per source so state never leaks between sources.
     */
    private function buildBookEntries(array $crjEntries, string $source, array $coaTemplate): array
    {
        $coaMap = $coaTemplate;

        $sumtotalprin      = 0.0;
        $sumtotalcrypt     = 0.0;
        $sumtotalinte      = 0.0;
        $sumtotalintecrypt = 0.0;
        $sumtotalvat       = 0.0;
        $sumtotaldr        = 0.0;
        $sumtotalcr        = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) {
                continue;
            }

            $lottype = $entry['lottype'];

            foreach ($entry['principal'] as $v) {
                $val = $this->helpers->parseFormattedAmount($v);
                if ($lottype === 'epi') {
                    $sumtotalcrypt += $val;
                } else {
                    $sumtotalprin += $val;
                }
                $sumtotalcr += $val;
            }
            foreach ($entry['interest'] as $v) {
                $val = $this->helpers->parseFormattedAmount($v);
                if ($lottype === 'epi') {
                    $sumtotalintecrypt += $val;
                } else {
                    $sumtotalinte += $val;
                }
                $sumtotalcr += $val;
            }
            foreach ($entry['intvat'] as $v) {
                $val = $this->helpers->parseFormattedAmount($v);
                if ($lottype === 'epi') {
                    $sumtotalintecrypt -= $val;
                } else {
                    $sumtotalinte -= $val;
                }
                $sumtotalvat += $val;
            }

            foreach ($entry['acctcode'] as $h => $code) {
                $dr  = $this->helpers->parseFormattedAmount($entry['debit'][$h]  ?? 0);
                $cr  = $this->helpers->parseFormattedAmount($entry['credit'][$h] ?? 0);
                $vat = $this->helpers->parseFormattedAmount($entry['sunvat'][$h] ?? 0);

                $sumtotalcr  += $cr;
                $sumtotaldr  += $dr;
                $sumtotalvat += $vat;

                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit']  += $dr;
                    $coaMap[$code]['credit'] += $cr - $vat;
                }
            }
        }

        $fixedCredits = [
            '200 500-01' => $sumtotalvat,
            '100 200-01' => $sumtotalprin,
            '100 200-07' => $sumtotalcrypt,
            '400 200-01' => $sumtotalinte,
            '400 200-02' => $sumtotalintecrypt,
        ];
        foreach ($fixedCredits as $code => $value) {
            if (isset($coaMap[$code])) {
                $coaMap[$code]['credit'] = $value;
            }
        }

        ksort($coaMap);

        $accountsData = [];
        foreach ($coaMap as $acct) {
            $dr = round((float) $acct['debit'],  2);
            $cr = round((float) $acct['credit'], 2);
            if ($dr === 0.0 && $cr === 0.0) {
                continue;
            }
            $accountsData[] = [
                'acctcode' => $acct['acctcode'],
                'acctname' => $acct['acctname'],
                'pdr'      => $this->helpers->formatOrDash($dr),
                'pcr'      => $this->helpers->formatOrDash($cr),
            ];
        }

        if (empty($accountsData)) {
            return [];
        }

        return [
            'data'    => $accountsData,
            'summary' => [
                'debit'  => $this->helpers->formatOrDash($sumtotaldr),
                'credit' => $this->helpers->formatOrDash($sumtotalcr),
            ],
        ];
    }

    private function checkAreaGprLocalThenHO(string $brcode): mixed
    {
        $areaGpr = areaGPR::select('brcode', 'areaid', 'areaname')
            ->groupBy('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->get();

        if ($areaGpr->isEmpty()) {
            $areaGpr = DB::connection('tfin')
                ->table('fin_tbl_areagpr')
                ->select('brcode', 'areaid', 'areaname')
                ->groupBy('brcode', 'areaid', 'areaname')
                ->where('brcode', '<>', $brcode)
                ->where('bookcode', $brcode)
                ->get();
        }

        return $areaGpr;
    }
}
