<?php

namespace App\Services\Finance\AccountsReceivable\CRJ;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CRJExcelSheetBuilder
{
    private int $row;
    private Worksheet $sheet;

    public function write(Worksheet $sheet, array $viewData, string $printType): void
    {
        $this->sheet = $sheet;
        $this->row   = 1;

        $this->writePageHeader($viewData['header']);

        foreach ($viewData['body'] as $source => $section) {
            $this->writeOrsourceSection($section);
            $this->writeAccountsSection($section['accounts']);
            $this->writeGpcSections($section['gpc'] ?? []);

            if (!empty($section['area_disc']['sections'])) {
                $this->writeGpcDisc($section['area_disc']);
            }

            $this->row++;
        }

        if (!empty($viewData['jv_info'])) {
            $this->writeJvSection($viewData['jv_info']);
        }

        if (!empty($viewData['breakdown'])) {
            $this->writeBreakdownSection($viewData['breakdown']);
        }

        // Auto-size columns A through M
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function writePageHeader(array $header): void
    {
        $title = $header['print_name'] ?? $header['title'] ?? 'CASH RECEIPT JOURNAL';
        $this->writeRow([$title], bold: true, bgColor: 'red');

        $branch = $header['branch_details'] ?? '';
        if ($branch) $this->writeRow([$branch], bold: true);

        $period = $header['covered_period'] ?? $header['period_covered'] ?? '';
        if ($period) $this->writeRow([$period]);

        if (!empty($header['jvno'])) $this->writeRow(['JV No: ' . $header['jvno']]);

        $this->row++;
    }

    // OR Source journal table (Date / OR# / Contract# / Payee / PayType / Principal / Interest / (gap) / AcctCode / Debit / Credit / EVAT)
    private function writeOrsourceSection(array $section): void
    {
        $sourceLine = ($section['source_name'] ?? '') . ' (' . ($section['source_code'] ?? '') . ')';
        $this->writeRow([$sourceLine], bold: true, bgColor: 'D9E1F2');

        $headers = ['Date', 'OR #', 'Contract #', 'Payee', 'Pay Type', 'Principal', 'Interest', '', 'Acct Code', 'Debit', 'Credit', 'EVAT'];
        $this->writeRow($headers, bold: true, bgColor: 'BDD7EE');

        $orData = $section['orsource']['data'] ?? [];
        foreach ($orData as $entry) {
            $rowCount = $entry['row_count'] ?? 1;
            for ($i = 0; $i < $rowCount; $i++) {
                $pay    = $entry['payment_lines'][$i] ?? null;
                $sun    = $entry['sundry_lines'][$i]  ?? null;
                $isFirst = ($i === 0);

                $this->setCells([
                    'A' => $isFirst ? $entry['ordate'] : '',
                    'B' => $isFirst ? $entry['ornum']  : '',
                    'C' => $isFirst ? $entry['contractnumber'] : '',
                    'D' => $isFirst ? $entry['payee']  : '',
                    'E' => $pay ? $pay['type']      : '',
                    'F' => $pay ? $pay['principal']  : '',
                    'G' => $pay ? $pay['interest']   : '',
                    'H' => $isFirst ? ($entry['evat'] ?? '') : '',
                    'I' => $sun ? $sun['code']   : '',
                    'J' => $sun ? $sun['debit']  : '',
                    'K' => $sun ? $sun['credit'] : '',
                    'L' => '',
                ]);
                $this->row++;
            }
        }

        // Summary row
        $summary = $section['orsource']['summary'] ?? [];
        $this->setCells([
            'D' => 'TOTAL',
            'F' => $summary['principal'] ?? '-',
            'G' => $summary['interest']  ?? '-',
            'H' => $summary['evat']      ?? '-',
            'J' => $summary['debit']     ?? '-',
            'K' => $summary['credit']    ?? '-',
        ], bold: true);
        $this->row++;
    }

    // Book entries (COA) table
    private function writeAccountsSection(array $accounts): void
    {
        if (empty($accounts['data'])) return;

        $this->row++;
        $this->writeRow(['BOOK ENTRIES'], bold: true, bgColor: 'E2EFDA');
        $this->writeRow(['Acct Code', 'Acct Title', 'Debit', 'Credit'], bold: true, bgColor: 'E2EFDA');

        foreach ($accounts['data'] as $acct) {
            $this->setCells([
                'A' => $acct['acctcode'],
                'B' => $acct['acctname'],
                'C' => $acct['pdr'],
                'D' => $acct['pcr'],
            ]);
            $this->row++;
        }

        $summary = $accounts['summary'] ?? [];
        if (!empty($summary)) {
            $this->setCells(['B' => 'TOTAL', 'C' => $summary['debit'] ?? '-', 'D' => $summary['credit'] ?? '-'], bold: true);
            $this->row++;
        }
    }

    // Dispatch GPC sections
    private function writeGpcSections(array $gpc): void
    {
        if (empty($gpc)) return;

        foreach ($gpc as $key => $data) {
            if (empty($data)) continue;

            match ($key) {
                'lots' => $this->writeGpcLots($data),
                'disc' => $this->writeGpcDisc($data),
                'plan' => $this->writeGpcPlanPlus($data, 'PLAN'),
                'plus' => $this->writeGpcPlanPlus($data, 'PLUS'),
                default => null,
            };
        }
    }

    // Lots GPC – 13 data columns + area sections
    private function writeGpcLots(array $data): void
    {
        $this->row++;
        $this->writeRow(['GROSS PROFIT COMPUTATION - LOTS'], bold: true, bgColor: 'FFF2CC');

        $hdrs = ['Year', 'Cash Sales', 'Less PCF+VAT', 'Dev Cost', 'Gross Profit', 'DP', 'FP', 'Installment', 'Total Inst', 'Less Disc', 'Less PCF+VAT', 'GPR%', 'Inst GP'];
        $this->writeRow($hdrs, bold: true, bgColor: 'FFF2CC');

        foreach ($data['sections'] ?? [] as $section) {
            $this->setCells(['A' => $section['label']], bold: true);
            $this->row++;

            foreach ($section['rows'] ?? [] as $r) {
                $this->setCells([
                    'A' => $r['contyear'],
                    'B' => $r['col1'],
                    'C' => $r['col2'],
                    'D' => $r['col3'],
                    'E' => $r['col4'],
                    'F' => $r['col5'],
                    'G' => $r['col6'],
                    'H' => $r['col7'],
                    'I' => $r['col9a'],
                    'J' => $r['coldisc'],
                    'K' => $r['col8'],
                    'L' => $r['col9'],
                    'M' => $r['col10'],
                ]);
                $this->row++;
            }

            $sub = $section['subtotal'] ?? [];
            if (!empty($sub)) {
                $this->setCells([
                    'A' => 'SUBTOTAL',
                    'B' => $sub['col11'] ?? '-',
                    'C' => $sub['col21'] ?? '-',
                    'D' => $sub['col31'] ?? '-',
                    'E' => $sub['col41'] ?? '-',
                    'F' => $sub['col51'] ?? '-',
                    'G' => $sub['col61'] ?? '-',
                    'H' => $sub['col71'] ?? '-',
                    'I' => $sub['col91'] ?? '-',
                    'J' => $sub['colx1'] ?? '-',
                    'K' => $sub['col81'] ?? '-',
                    'M' => $sub['col101'] ?? '-',
                ], bold: true);
                $this->row++;
            }
        }

        $gt = $data['grand_total'] ?? [];
        if (!empty($gt)) {
            $this->setCells([
                'A' => 'GRAND TOTAL',
                'B' => $gt['gcol11'] ?? '-',
                'C' => $gt['gcol21'] ?? '-',
                'D' => $gt['gcol31'] ?? '-',
                'E' => $gt['gcol41'] ?? '-',
                'F' => $gt['gcol51'] ?? '-',
                'G' => $gt['gcol61'] ?? '-',
                'H' => $gt['gcol71'] ?? '-',
                'I' => $gt['gcol91'] ?? '-',
                'J' => $gt['gcolx1'] ?? '-',
                'K' => $gt['gcol81'] ?? '-',
            ], bold: true);
            $this->row++;
        }
    }

    // Discount GPC – 6 data columns + area sections
    private function writeGpcDisc(array $data): void
    {
        $this->row++;
        $this->writeRow(['GROSS PROFIT COMPUTATION - DISCOUNT'], bold: true, bgColor: 'FCE4D6');

        $hdrs = ['Year', 'Discount', 'Less PCF+VAT', 'Net of PCF+VAT', 'GPR%', 'GP', 'Net Disc'];
        $this->writeRow($hdrs, bold: true, bgColor: 'FCE4D6');

        foreach ($data['sections'] ?? [] as $section) {
            $this->setCells(['A' => $section['label']], bold: true);
            $this->row++;

            foreach ($section['rows'] ?? [] as $r) {
                $this->setCells([
                    'A' => $r['contyear'],
                    'B' => $r['col1'],
                    'C' => $r['col2'],
                    'D' => $r['col3'],
                    'E' => $r['col4'],
                    'F' => $r['col5'],
                    'G' => $r['col6'],
                ]);
                $this->row++;
            }

            $sub = $section['subtotal'] ?? [];
            if (!empty($sub)) {
                $this->setCells([
                    'A' => 'SUBTOTAL',
                    'B' => $sub['col11'] ?? '-',
                    'C' => $sub['col21'] ?? '-',
                    'D' => $sub['col31'] ?? '-',
                    'E' => $sub['col41'] ?? '-',
                    'F' => $sub['col51'] ?? '-',
                ], bold: true);
                $this->row++;
            }
        }

        $gt = $data['grand_total'] ?? [];
        if (!empty($gt)) {
            $this->setCells([
                'A' => 'GRAND TOTAL',
                'B' => $gt['gcol11'] ?? '-',
                'C' => $gt['gcol21'] ?? '-',
                'D' => $gt['gcol31'] ?? '-',
                'E' => $gt['gcol41'] ?? '-',
                'F' => $gt['gcol51'] ?? '-',
            ], bold: true);
            $this->row++;
        }
    }

    // Plan / Plus GPC – 12 data columns (yr/col1-col10)
    private function writeGpcPlanPlus(array $data, string $label): void
    {
        $this->row++;
        $this->writeRow(["GROSS PROFIT COMPUTATION - {$label}"], bold: true, bgColor: 'E2EFDA');

        $hdrs = ['Year', 'Cash', 'VAT', 'Cost', 'GP Cash', 'DP', 'FP', 'Inst', 'Total Inst', 'VAT Inst', 'GPR%', 'Inst GP'];
        $this->writeRow($hdrs, bold: true, bgColor: 'E2EFDA');

        foreach ($data['rows'] ?? [] as $r) {
            $this->setCells([
                'A' => $r['yr'],
                'B' => $r['col1'],
                'C' => $r['col2'],
                'D' => $r['col3'],
                'E' => $r['col4'],
                'F' => $r['col5'],
                'G' => $r['col6'],
                'H' => $r['col7'],
                'I' => $r['col7a'],
                'J' => $r['col8'],
                'K' => $r['col9'],
                'L' => $r['col10'],
            ]);
            $this->row++;
        }

        $sub = $data['subtotal'] ?? [];
        if (!empty($sub)) {
            $this->setCells([
                'A' => 'SUBTOTAL',
                'B' => $sub['col11'] ?? '-',
                'C' => $sub['col21'] ?? '-',
                'D' => $sub['col31'] ?? '-',
                'E' => $sub['col41'] ?? '-',
                'F' => $sub['col51'] ?? '-',
                'G' => $sub['col61'] ?? '-',
                'H' => $sub['col71'] ?? '-',
                'I' => $sub['col81'] ?? '-',
                'J' => $sub['col91'] ?? '-',
                'L' => $sub['col101'] ?? '-',
            ], bold: true);
            $this->row++;
        }

        $gt = $data['grand_total'] ?? [];
        if (!empty($gt)) {
            $this->setCells([
                'A' => 'GRAND TOTAL',
                'B' => $gt['gcol11'] ?? '-',
                'C' => $gt['gcol21'] ?? '-',
                'D' => $gt['gcol31'] ?? '-',
                'E' => $gt['gcol41'] ?? '-',
                'F' => $gt['gcol51'] ?? '-',
                'G' => $gt['gcol61'] ?? '-',
                'H' => $gt['gcol71'] ?? '-',
                'I' => $gt['gcol81'] ?? '-',
                'J' => $gt['gcol91'] ?? '-',
                'L' => $gt['gcol101'] ?? '-',
            ], bold: true);
            $this->row++;
        }
    }

    // JV entries
    private function writeJvSection(array $jvInfo): void
    {
        $this->row++;
        $this->writeRow(['JOURNAL VOUCHER ENTRIES'], bold: true, bgColor: 'D9D9D9');
        $this->writeRow(['JV No', 'Account Code', 'Account Title', 'Debit', 'Credit'], bold: true, bgColor: 'D9D9D9');

        foreach ($jvInfo as $jvno => $lines) {
            foreach ($lines as $line) {
                // Skip TOTAL rows (acctcode is empty)
                if (($line['acctcode'] ?? '') === '' && strtoupper($line['acctname'] ?? '') === 'TOTAL') {
                    $this->setCells([
                        'A' => $jvno,
                        'B' => '',
                        'C' => 'TOTAL',
                        'D' => $line['debit']  ?? '-',
                        'E' => $line['credit'] ?? '-',
                    ], bold: true);
                } else {
                    $this->setCells([
                        'A' => $jvno,
                        'B' => $line['acctcode'] ?? '',
                        'C' => $line['acctname'] ?? '',
                        'D' => $line['debit']    ?? '-',
                        'E' => $line['credit']   ?? '-',
                    ]);
                }
                $this->row++;
            }
        }
    }

    // Breakdown (per-year lot/plan summary)
    private function writeBreakdownSection(array $breakdown): void
    {
        $this->row++;
        $this->writeRow(['BREAKDOWN'], bold: true, bgColor: 'D9D9D9');
        $this->writeRow(['Contract Year', 'On Lot', 'On Plan'], bold: true, bgColor: 'D9D9D9');

        foreach ($breakdown as $row) {
            $isTotal = strtoupper((string) ($row['xcontyear'] ?? '')) === 'TOTAL';
            $this->setCells([
                'A' => $row['xcontyear'],
                'B' => $row['xonlot'],
                'C' => $row['xonplan'],
            ], bold: $isTotal);
            $this->row++;
        }
    }

    // Low-level helpers

    /** Write an array of values starting at column A on the current row */
    private function writeRow(array $values, bool $bold = false, string $bgColor = ''): void
    {
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'];
        foreach ($values as $i => $val) {
            if (!isset($cols[$i])) break;
            $cell = $this->sheet->getCell($cols[$i] . $this->row);
            $cell->setValue($val);
            if ($bold) {
                $cell->getStyle()->getFont()->setBold(true);
            }
        }

        if ($bgColor !== '') {
            $lastCol = $cols[min(count($values) - 1, count($cols) - 1)];
            $this->sheet->getStyle("A{$this->row}:{$lastCol}{$this->row}")
                ->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB($bgColor);
        }

        $this->row++;
    }

    /** Write named columns (e.g. ['A' => 'value', 'C' => 123]) on the current row */
    private function setCells(array $cellValues, bool $bold = false): void
    {
        foreach ($cellValues as $col => $val) {
            $cell = $this->sheet->getCell($col . $this->row);
            $cell->setValue($val);
            if ($bold) {
                $cell->getStyle()->getFont()->setBold(true);
            }
        }
    }
}
