<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Journal Voucher</title>
    <style>
        @page { margin: 100px 24px 55px; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #222; }
        header { position: fixed; top: -78px; left: 0; right: 0; }
        footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 20px; }
        .page-number:before { content: "Page: " counter(page); }
        .report-title { margin: 0 0 5px; font-family: Arial, sans-serif; font-size: 18px; font-weight: bold; }
        .report-branch { margin-bottom: 5px; font-family: Arial, sans-serif; font-size: 12px; text-transform: uppercase; }
        .report-period { font-family: Arial, sans-serif; font-size: 10px; }
        .report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; }
        .report-table th { padding: 7px 3px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 7px; }
        .report-table td { padding: 6px 3px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.5; overflow-wrap: break-word; }
        .alternate { background: #f7f8f9; }
        .report-table .group-start td { border-top: 2px solid #aeb7bf; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb1-header-main')
    @php
        $totals = array_fill_keys(['drcost', 'mkt', 'gen', 'park', 'head', 'confi', 'central', 'prov', 'nDebit', 'nCredit'], 0);
    @endphp
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 9%;" rowspan="2">DATE</th>
                <th style="width: 7%;" rowspan="2">NUMBER</th>
                <th style="width: 7%;" rowspan="2">DIRECT COST (500)</th>
                <th style="width: 7%;" rowspan="2">MKTG & SELLING (600)</th>
                <th style="width: 7%;" rowspan="2">GEN & ADMIN (700)</th>
                <th style="width: 7%;" rowspan="2">PARK OPER. (800)</th>
                <th style="width: 7%;" rowspan="2">HEAD OFFICE (900)</th>
                <th style="width: 7%;" rowspan="2">CONFI EXP (1000)</th>
                <th style="width: 7%;" rowspan="2">CENTRAL (1100)</th>
                <th style="width: 7%;" rowspan="2">PROV FOR INC. TAX (1200)</th>
                <th style="width: 28%;" colspan="3">SUNDRIES</th>
            </tr>
            <tr><th>ACCT. CODE</th><th>DEBIT</th><th>CREDIT</th></tr>
        </thead>
        <tbody>
            @forelse ($body as $data)
                @php
                    foreach ($totals as $key => $amount) {
                        $totals[$key] += $data[$key];
                    }
                @endphp
                @php
                    $lineCount = max(1, count($data['AcctCode'] ?? []), count($data['cDebit'] ?? []), count($data['cCredit'] ?? []));
                    $rowClass = $loop->even ? 'alternate' : '';
                @endphp
                @for ($line = 0; $line < $lineCount; $line++)
                    <tr class="{{ $rowClass }}">
                        <td class="center">{{ $line == 0 && !empty($data['Date']) ? \Carbon\Carbon::parse($data['Date'])->format('M-d-y') : '' }}</td>
                        <td class="center">{{ $line == 0 ? $data['JvNum'] : '' }}</td>
                        @foreach (['drcost', 'mkt', 'gen', 'park', 'head', 'confi', 'central', 'prov'] as $key)
                            <td class="amount">{{ $line == 0 ? ($data[$key] == 0 ? '-' : number_format($data[$key], 2)) : '' }}</td>
                        @endforeach
                        <td>{{ $data['AcctCode'][$line] ?? '' }}</td>
                        @php
                            $debit = $data['cDebit'][$line] ?? 0;
                            $credit = $data['cCredit'][$line] ?? 0;
                        @endphp
                        <td class="amount">{{ (float) $debit == 0 ? '-' : number_format($debit, 2) }}</td>
                        <td class="amount">{{ (float) $credit == 0 ? '-' : number_format($credit, 2) }}</td>
                    </tr>
                @endfor
            @empty
                <tr><td colspan="13" class="empty">No records found for this period.</td></tr>
            @endforelse
            <tr class="group-start">
                <td colspan="2" class="amount"><strong>TOTAL</strong></td>
                @foreach (['drcost', 'mkt', 'gen', 'park', 'head', 'confi', 'central', 'prov'] as $key)
                    <td class="amount"><strong>{{ $totals[$key] == 0 ? '-' : number_format($totals[$key], 2) }}</strong></td>
                @endforeach
                <td></td>
                <td class="amount">{{ $totals['nDebit'] == 0 ? '-' : number_format($totals['nDebit'], 2) }}</td>
                <td class="amount">{{ $totals['nCredit'] == 0 ? '-' : number_format($totals['nCredit'], 2) }}</td>
            </tr>
            @php
                $totalDebits = $totals['drcost'] + $totals['mkt'] + $totals['gen'] + $totals['park'] + $totals['head'] + $totals['confi'] + $totals['central'] + $totals['prov'] + $totals['nDebit'];
                $totalCredits = $totals['nCredit'];
            @endphp
            <tr>
                <td colspan="11" class="amount"><strong>TOTAL DEBITS</strong></td>
                <td class="amount"><strong>{{ $totalDebits == 0 ? '-' : number_format($totalDebits, 2) }}</strong></td>
                <td></td>
            </tr>
            <tr>
                <td colspan="11" class="amount"><strong>TOTAL CREDITS</strong></td>
                <td></td>
                <td class="amount"><strong>{{ $totalCredits == 0 ? '-' : number_format($totalCredits, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
