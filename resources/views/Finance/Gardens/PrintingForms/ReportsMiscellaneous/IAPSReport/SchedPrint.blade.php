<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Check Disbursement Schedule</title>
    <style>
        @page { margin: 100px 24px 55px; }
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
        .report-table .release-date td { border: 0; padding: 16px 3px 12px; text-align: center; font-family: Arial, sans-serif; font-weight: bold; }
        .release-label { font-size: 10px; line-height: 1.2; }
        .release-value { font-size: 20px; line-height: 1.2; }
        .report-table .total td { border: 0; padding-top: 8px; padding-bottom: 18px; font-weight: bold; }
        .report-table .total td:last-child { border-top: 2px solid #444; }
        .report-table .date-total td { border: 0; padding: 7px 3px; font-weight: bold; }
        .report-table .date-total .summary-rule { border-top: 2px solid #444; border-bottom: 2px solid #444; }
        .total-label { letter-spacing: 4px; margin-left: 12px; }
        .report-table .grand-total td { border: 0; padding: 20px 3px 8px; font-family: Arial, sans-serif; font-size: 14px; }
        .grand-amount { display: block; border-top: 3px double #444; border-bottom: 3px double #444; padding: 3px 0; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.sched-header-main')
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 13%;">BRANCH</th>
                <th style="width: 11%;">CHECK DATE</th>
                <th style="width: 12%;">CHECK NUMBER</th>
                <th style="width: 22%;">BANK</th>
                <th style="width: 26%;">PAYEE</th>
                <th style="width: 16%;">AMOUNT</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotal = 0; @endphp
            @forelse ($body as $mainDate => $branches)
                @php $dateTotal = 0; @endphp
                <tr class="release-date">
                    <td colspan="6">
                        <div class="release-label">DATE RELEASED</div>
                        <div class="release-value">{{ strtoupper(\Carbon\Carbon::parse($mainDate)->format('d M Y')) }}</div>
                    </td>
                </tr>
                @foreach ($branches as $brName => $checks)
                    @php $branchTotal = 0; @endphp
                    @foreach ($checks as $item)
                        @php $branchTotal += $item['CheckAmt']; @endphp
                        <tr class="{{ $loop->even ? 'alternate' : '' }}">
                            <td>{{ $brName }}</td>
                            <td class="center">{{ \Carbon\Carbon::parse($item['Date'])->format('d M Y') }}</td>
                            <td class="center">{{ $item['CK'] }}</td>
                            <td>{{ $item['Bank'] }}</td>
                            <td>{{ $item['Payee'] }}</td>
                            <td class="amount">{{ number_format($item['CheckAmt'], 2) }}</td>
                        </tr>
                    @endforeach
                    @php $dateTotal += $branchTotal; @endphp
                    <tr class="total">
                        <td colspan="5" class="amount">TOTAL</td>
                        <td class="amount">{{ number_format($branchTotal, 2) }}</td>
                    </tr>
                @endforeach
                @php $grandTotal += $dateTotal; @endphp
                <tr class="date-total">
                    <td colspan="3"></td>
                    <td colspan="2" class="summary-rule">&lt;&lt; &nbsp; {{ strtoupper(\Carbon\Carbon::parse($mainDate)->format('d M Y')) }} &nbsp; &gt;&gt; <span class="total-label">TOTAL</span></td>
                    <td class="amount summary-rule">{{ number_format($dateTotal, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No check disbursements found for this period.</td></tr>
            @endforelse
            @if (count($body))
                <tr class="grand-total">
                    <td colspan="5" class="amount">GRAND TOTAL</td>
                    <td class="amount"><span class="grand-amount">{{ number_format($grandTotal, 2) }}</span></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
