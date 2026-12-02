<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>RFV Check Register Book</title>
    <style>
        @page { margin: 24px 24px 50px; }
        body { font-family: Arial, sans-serif; font-size: 10px; color: #222; }
        footer { position: fixed; bottom: -30px; left: 0; right: 0; }
        .page-number:before { content: "Page " counter(page); }
        .report-title { margin-bottom: 5px; font-size: 18px; font-weight: bold; }
        .report-branch { margin-bottom: 5px; font-size: 12px; text-transform: uppercase; }
        .report-period { font-size: 10px; font-weight: normal; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { padding: 7px 5px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 9px; }
        td { padding: 7px 5px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.4; overflow-wrap: break-word; }
        .heading { padding: 0 0 16px; border: 0; background: white; text-align: left; }
        .bank { background: #f0f2f4; font-weight: bold; text-align: right; page-break-after: avoid; }
        .alternate { background: #f7f8f9; }
        .amount { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .total { font-weight: bold; background: #e9edf0; }
        .summary { page-break-before: always; }
        footer td { padding: 0; border: 0; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    <table>
        <thead>
            <tr>
                <th colspan="6" class="heading">
                    <div class="report-title">CHECK REGISTER BOOK</div>
                    <div class="report-branch">{{ $header['branch_name'] }}</div>
                    <div class="report-period"><b>{{ $header['month'] }} {{ $header['year'] }}</b> &nbsp; | &nbsp; Period coverage: {{ $header['period'] }}</div>
                </th>
            </tr>
            <tr>
                <th style="width: 10%;">DATE</th>
                <th style="width: 36%;">PAYEE</th>
                <th style="width: 10%;">RFV #</th>
                <th style="width: 13%;">CHECK #</th>
                <th style="width: 16%;">AMOUNT</th>
                <th style="width: 15%;">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bankReports as $bank)
                <tr class="bank"><td colspan="6">{{ $bank['bank'] }}</td></tr>
                @foreach ($bank['rows'] as $row)
                    <tr class="{{ $loop->even ? 'alternate' : '' }}">
                        <td>{{ \Carbon\Carbon::parse($row['date'])->format('d-M') }}</td>
                        <td>{{ $row['payee'] }}</td>
                        <td class="center">{{ $row['rfvnumber'] ?: '-' }}</td>
                        <td class="center">{{ $row['checknumber'] }}</td>
                        <td class="amount">{{ $row['amount'] == 0 ? '-' : number_format($row['amount'], 2) }}</td>
                        <td class="center">{{ $row['status'] }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="4" class="amount">{{ $bank['bank'] }} TOTAL</td>
                    <td class="amount">{{ $bank['total'] == 0 ? '-' : number_format($bank['total'], 2) }}</td>
                    <td></td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">No checks found for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="summary">
        <thead>
            <tr>
                <th colspan="3" class="heading">
                    <div class="report-title">CHECK DISBURSEMENT SUMMARY</div>
                    <div class="report-branch">{{ $header['branch_name'] }}</div>
                    <div class="report-period"><b>{{ $header['month'] }} {{ $header['year'] }}</b> &nbsp; | &nbsp; Period coverage: {{ $header['period'] }}</div>
                </th>
            </tr>
            <tr><th style="width: 54%;">BANK NAME</th><th style="width: 23%;">DEBIT</th><th style="width: 23%;">CREDIT</th></tr>
        </thead>
        <tbody>
            @foreach ($bankReports as $bank)
                @if ($bank['total'] > 0)
                    <tr>
                        <td>{{ $bank['bank'] }}</td>
                        <td class="amount">-</td>
                        <td class="amount">{{ number_format($bank['total'], 2) }}</td>
                    </tr>
                @endif
            @endforeach
            <tr>
                <td>VOUCHERS PAYABLE</td>
                <td class="amount">{{ $grandTotal == 0 ? '-' : number_format($grandTotal, 2) }}</td>
                <td class="amount">-</td>
            </tr>
            <tr class="total">
                <td>TOTAL</td>
                <td class="amount">{{ $grandTotal == 0 ? '-' : number_format($grandTotal, 2) }}</td>
                <td class="amount">{{ $grandTotal == 0 ? '-' : number_format($grandTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
