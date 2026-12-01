<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>List of Outstanding Checks</title>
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
        .report-table .bank-spacing td { height: 16px; padding: 0; border: 0; background: #fff; line-height: 0; }
        .alternate { background: #f7f8f9; }
        .report-table .group-start td { border-top: 2px solid #aeb7bf; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
        .section { page-break-before: always; }
        .section-title { background: #f0f2f4; font-weight: bold; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.outstanding-header-main')
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 16%;">CHECK DATE</th>
                <th style="width: 39%;">PAYEE</th>
                <th style="width: 13%;">DV #</th>
                <th style="width: 14%;">CHECK #</th>
                <th style="width: 18%;">AMOUNT</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($body as $bank => $checks)
                @php $bankTotal = 0; @endphp
                <tr class="section-title"><td colspan="5" class="amount">{{ $bank }}</td></tr>
                @foreach ($checks as $check)
                    @php $bankTotal += $check['CheckAmt']; @endphp
                    <tr class="{{ $loop->even ? 'alternate' : '' }}">
                        <td>{{ empty($check['Date']) ? '' : \Carbon\Carbon::parse($check['Date'])->format('Y-m-d') }}</td>
                        <td>{{ $check['Payee'] }}</td>
                        <td class="center">{{ $check['DV'] ?: '-' }}</td>
                        <td class="center">{{ $check['CK'] ?: '-' }}</td>
                        <td class="amount">{{ $check['CheckAmt'] == 0 ? '-' : number_format($check['CheckAmt'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="group-start">
                    <td colspan="4" class="amount"><strong>BANK TOTAL</strong></td>
                    <td class="amount"><strong>{{ $bankTotal == 0 ? '-' : number_format($bankTotal, 2) }}</strong></td>
                </tr>
                @unless ($loop->last)
                    <tr class="bank-spacing"><td colspan="5"></td></tr>
                @endunless
            @empty
                <tr><td colspan="5" class="empty">No outstanding checks found for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
