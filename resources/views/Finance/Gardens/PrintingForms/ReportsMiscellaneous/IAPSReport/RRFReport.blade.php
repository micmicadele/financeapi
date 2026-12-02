<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Replenishment of Revolving Fund</title>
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
        .report-table th { padding: 8px 5px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 9px; }
        .report-table td { padding: 7px 5px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.5; overflow-wrap: break-word; }
        .alternate { background: #f7f8f9; }
        .report-table .group-start td { border-top: 2px solid #aeb7bf; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.rrf-header-main')

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 6%;">RRF #</th>
                <th style="width: 9%;">RRF DATE</th>
                <th style="width: 35%;">PARTICULARS</th>
                <th style="width: 7%;">RRV #</th>
                <th style="width: 9%;">RRV DATE</th>
                <th style="width: 10%;" class="amount">AMOUNT</th>
                <th style="width: 15%;">CV #</th>
                <th style="width: 9%;">AL #</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($body as $data)
                <tr class="{{ $loop->even ? 'alternate' : '' }} {{ $data['RrfNum'] !== '' ? 'group-start' : '' }}">
                    <td class="center">{{ $data['RrfNum'] }}</td>
                    <td class="center">{{ empty($data['RrfDate']) ? '' : \Carbon\Carbon::parse($data['RrfDate'])->format('Y-m-d') }}</td>
                    <td>{{ $data['Particular'] }}</td>
                    <td class="center">{{ $data['RfvNum'] }}</td>
                    <td class="center">{{ empty($data['RfvDate']) ? '' : \Carbon\Carbon::parse($data['RfvDate'])->format('Y-m-d') }}</td>
                    <td class="amount">{{ $data['RfvAmount'] == 0 ? '-' : number_format($data['RfvAmount'], 2) }}</td>
                    <td>
                        @foreach ($data['CvNum'] ?? [] as $cvn)
                            <div>{{ $cvn }}</div>
                        @endforeach
                    </td>
                    <td>{{ trim($data['JvNum'] ?? '') === '0' ? '-' : trim($data['JvNum'] ?? '') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">No records found for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
