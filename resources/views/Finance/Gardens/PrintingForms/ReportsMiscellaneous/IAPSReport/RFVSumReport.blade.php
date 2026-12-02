<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Revolving Fund Voucher Summary</title>
    <style>
        @page {
            margin: 78px 28px 55px;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #222;
        }

        header {
            position: fixed;
            top: -54px;
            left: 0;
            right: 0;
        }

        footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .report-title,
        .report-month {
            font-size: 11px;
            font-weight: normal;
            line-height: 1.1;
        }

        .report-period {
            font-size: 7px;
            font-weight: bold;
            line-height: 1.2;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table tr {
            page-break-inside: avoid;
        }

        .report-table th {
            padding: 7px 3px;
            background: #e9edf0;
            border: 1px solid #c7cdd2;
            font-size: 7px;
        }

        .report-table td {
            padding: 6px 3px;
            border: 1px solid #dce0e3;
            vertical-align: top;
            line-height: 1.5;
            overflow-wrap: break-word;
        }

        .alternate {
            background: #f7f8f9;
        }

        .report-table .group-start td {
            border-top: 2px solid #aeb7bf;
        }

        .center {
            text-align: center;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            color: #666;
        }
    </style>
</head>

<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.rfvsum-header-main')
    @php
    $totals = array_fill_keys(['rf', 'drcost', 'mkt', 'gen', 'park', 'head', 'confi', 'central', 'prov', 'nDebit', 'nCredit'], 0);
    @endphp
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 3%;" rowspan="2">DATE</th>
                <th style="width: 5%;" rowspan="2">NUMBER</th>
                <th style="width: 12%;" rowspan="2">PAYEE</th>
                <th style="width: 6%;" rowspan="2">CHK NO.</th>
                <th style="width: 7%;" rowspan="2">CHK DATE</th>
                <th style="width: 5%;" rowspan="2">RF (100 100-02-54)</th>
                <th style="width: 5%;" rowspan="2">DIRECT COST (500)</th>
                <th style="width: 5%;" rowspan="2">MKTG & SELLING (600)</th>
                <th style="width: 5%;" rowspan="2">GEN & ADMIN (700)</th>
                <th style="width: 5%;" rowspan="2">PARK OPER. (800)</th>
                <th style="width: 5%;" rowspan="2">HEAD OFFICE (900)</th>
                <th style="width: 5%;" rowspan="2">CONFI EXP (1000)</th>
                <th style="width: 5%;" rowspan="2">CENTRAL (1100)</th>
                <th style="width: 5%;" rowspan="2">PROV FOR INC. TAX (1200)</th>
                <th style="width: 22%;" colspan="3">SUNDRIES</th>
            </tr>
            <tr>
                <th>ACCT. CODE</th>
                <th>DEBIT</th>
                <th>CREDIT</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($body as $data)
            @php
            foreach ($totals as $key => $amount) {
            $totals[$key] += $data[$key];
            }
            @endphp
            <tr class="{{ $loop->even ? 'alternate' : '' }}">
                <td class="center">{{ empty($data['Date']) ? '' : \Carbon\Carbon::parse($data['Date'])->format('d') }}</td>
                <td class="center">{{ $data['rfvnumber'] }}</td>
                <td>{{ $data['Payee'] }}</td>
                <td>{{ $data['chkNo'] }}</td>
                <td class="center">{{ empty($data['chkDate']) ? '' : \Carbon\Carbon::parse($data['chkDate'])->format('m/d/Y') }}</td>
                @foreach (['rf', 'drcost', 'mkt', 'gen', 'park', 'head', 'confi', 'central', 'prov'] as $key)
                <td class="amount">{{ $data[$key] == 0 ? '-' : number_format($data[$key], 2) }}</td>
                @endforeach
                <td>
                    @foreach ($data['AcctCode'] ?? [] as $account)
                    <div>{{ $account }}</div>
                    @endforeach
                </td>
                <td class="amount">
                    @foreach ($data['cDebit'] ?? [] as $amount)
                    <div>{{ (float) $amount == 0 ? '-' : number_format($amount, 2) }}</div>
                    @endforeach
                </td>
                <td class="amount">
                    @foreach ($data['cCredit'] ?? [] as $amount)
                    <div>{{ (float) $amount == 0 ? '-' : number_format($amount, 2) }}</div>
                    @endforeach
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="17" class="empty">No records found for this period.</td>
            </tr>
            @endforelse
            <tr class="group-start">
                <td colspan="5" class="amount"><strong>TOTAL</strong></td>
                @foreach (['rf', 'drcost', 'mkt', 'gen', 'park', 'head', 'confi', 'central', 'prov'] as $key)
                <td class="amount"><strong>{{ $totals[$key] == 0 ? '-' : number_format($totals[$key], 2) }}</strong></td>
                @endforeach
                <td></td>
                <td class="amount">{{ $totals['nDebit'] == 0 ? '-' : number_format($totals['nDebit'], 2) }}</td>
                <td class="amount">{{ $totals['nCredit'] == 0 ? '-' : number_format($totals['nCredit'], 2) }}</td>
            </tr>
        </tbody>
    </table>
    @php
    $totalDebits = $totals['drcost'] + $totals['mkt'] + $totals['gen'] + $totals['park'] + $totals['head'] + $totals['confi'] + $totals['central'] + $totals['prov'] + $totals['nDebit'];
    $totalCredits = $totals['rf'] + $totals['nCredit'];
    @endphp
    <p><strong>TOTAL DEBITS:</strong> {{ $totalDebits == 0 ? '-' : number_format($totalDebits, 2) }}</p>
    <p><strong>TOTAL CREDITS:</strong> {{ $totalCredits == 0 ? '-' : number_format($totalCredits, 2) }}</p>
</body>

</html>