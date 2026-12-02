<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $header['title'] }}</title>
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
        .report-table th { padding: 7px 4px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 9px; }
        .report-table td { padding: 6px 4px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.5; overflow-wrap: break-word; }
        .alternate { background: #f7f8f9; }
        .center { text-align: center; }
        .report-table .total td { font-weight: bold; background: #f0f2f4; border-top: 2px solid #aeb7bf; text-align: right; }
        .empty { text-align: center; color: #666; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.dvm-header-main')
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 9%;">DV DATE</th>
                <th style="width: 11%;">DV NUMBER</th>
                <th style="width: 10%;">JV NUMBER</th>
                <th style="width: 32%;">PARTICULARS</th>
                <th style="width: 14%;">REMARKS</th>
                <th style="width: 12%;">ENCODED BY</th>
                <th style="width: 12%;">EDITED BY</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($body as $dvData)
                <tr class="{{ $loop->even ? 'alternate' : '' }}">
                    <td class="center">{{ empty($dvData['DvDate']) ? '-' : \Carbon\Carbon::parse($dvData['DvDate'])->format('m/d/Y') }}</td>
                    <td class="center">{{ $dvData['DvNum'] }}</td>
                    <td class="center">{{ $dvData['JvNum'] ?? '' }}</td>
                    <td>{{ $dvData['Particulars'] }}</td>
                    <td>{{ $dvData['Remarks'] ?? '' }}</td>
                    <td>{{ $dvData['Encoded'] }}</td>
                    <td>{{ $dvData['Edited'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No disbursement vouchers prepared by branch found for this period.</td></tr>
            @endforelse
            <tr class="total"><td colspan="7">TOTAL COUNT: {{ count($body) }}</td></tr>
        </tbody>
    </table>
</body>
</html>
