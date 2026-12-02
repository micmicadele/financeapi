<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Check Register Book</title>
    <style>
        @page { margin: 24px 24px 55px; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        header { position: fixed; top: -78px; left: 0; right: 0; }
        footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 20px; }
        .page-number:before { content: "Page: " counter(page); }
        .report-title { margin: 0 0 5px; font-family: Arial, sans-serif; font-size: 18px; font-weight: bold; }
        .report-branch { margin-bottom: 5px; font-family: Arial, sans-serif; font-size: 12px; text-transform: uppercase; }
        .report-period { font-family: Arial, sans-serif; font-size: 10px; }
        .report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; }
        .report-table th { padding: 7px 3px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 9px; }
        .report-table td { padding: 6px 3px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.5; overflow-wrap: break-word; }
        .alternate { background: #f7f8f9; }
        .report-table .group-start td { border-top: 2px solid #aeb7bf; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
        .section { page-break-before: always; }
        .section-title { background: #f0f2f4; font-weight: bold; }
        .report-heading { text-align: left; }
        .report-table th.report-heading { border: 0; background: white; padding: 0 0 16px; font-weight: normal; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @php $bankTotals = []; $grandTotal = 0; @endphp
    <table class="report-table">
        <thead>
            <tr><th colspan="7" class="report-heading">
    <div class="report-title">CHECK REGISTER BOOK</div>
    <div class="report-branch">{{ $header['branch_name'] }}</div>
    <div class="report-period">
        <b>{{ $header['month'] }} {{ $header['year'] }}</b>
        &nbsp; | &nbsp; Period coverage: {{ $header['period'] }}
    </div>

</th></tr>
            <tr>
                <th style="width: 13%;">CHECK DATE</th>
                <th style="width: 29%;">PAYEE</th>
                <th style="width: 9%;">RFV #</th>
                <th style="width: 9%;">DV #</th>
                <th style="width: 12%;">CHECK #</th>
                <th style="width: 15%;">AMOUNT</th>
                <th style="width: 13%;">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($body as $bank => $checks)
                @php $bankTotal = 0; @endphp
                <tr class="section-title"><td colspan="7" class="amount">{{ $bank }}</td></tr>
                @foreach ($checks as $check)
                    @php $bankTotal += $check['CheckAmt']; @endphp
                    <tr class="{{ $loop->even ? 'alternate' : '' }}">
                        <td>{{ empty($check['Date']) ? '' : \Carbon\Carbon::parse($check['Date'])->format('d-M-Y') }}</td>
                        <td>{{ $check['Payee'] }}</td>
                        <td class="center">{{ $check['RFV'] ?: '-' }}</td>
                        <td class="center">{{ $check['DV'] ?: '-' }}</td>
                        <td class="center">{{ $check['CK'] ?: '-' }}</td>
                        <td class="amount">{{ $check['CheckAmt'] == 0 ? '-' : number_format($check['CheckAmt'], 2) }}</td>
                        <td class="center">{{ $check['CStat'] }}</td>
                    </tr>
                @endforeach
                @php
                    if ($bankTotal > 0) {
                        $bankTotals[$bank] = $bankTotal;
                        $grandTotal += $bankTotal;
                    }
                @endphp
                <tr class="group-start">
                    <td colspan="5" class="amount"><strong>BANK TOTAL</strong></td>
                    <td class="amount"><strong>{{ $bankTotal == 0 ? '-' : number_format($bankTotal, 2) }}</strong></td>
                    <td></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No checks found for this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="report-table section">
        <thead>
            <tr><th colspan="3" class="report-heading">
    <div class="report-title">CHECK DISBURSEMENT SUMMARY</div>
    <div class="report-branch">{{ $header['branch_name'] }}</div>
    <div class="report-period">
        <b>{{ $header['month'] }} {{ $header['year'] }}</b>
        &nbsp; | &nbsp; Period coverage: {{ $header['period'] }}
    </div>

</th></tr>
            <tr><th style="width: 54%;">BANK NAME</th><th style="width: 23%;">DEBIT</th><th style="width: 23%;">CREDIT</th></tr>
        </thead>
        <tbody>
            @foreach ($bankTotals as $bank => $amount)
                <tr><td>{{ $bank }}</td><td class="amount">-</td><td class="amount">{{ $amount == 0 ? '-' : number_format($amount, 2) }}</td></tr>
            @endforeach
            <tr><td>VOUCHERS PAYABLE</td><td class="amount">{{ $grandTotal == 0 ? '-' : number_format($grandTotal, 2) }}</td><td class="amount">-</td></tr>
            <tr class="group-start"><td><strong>TOTAL</strong></td><td class="amount"><strong>{{ $grandTotal == 0 ? '-' : number_format($grandTotal, 2) }}</strong></td><td class="amount"><strong>{{ $grandTotal == 0 ? '-' : number_format($grandTotal, 2) }}</strong></td></tr>
        </tbody>
    </table>
</body>
</html>
