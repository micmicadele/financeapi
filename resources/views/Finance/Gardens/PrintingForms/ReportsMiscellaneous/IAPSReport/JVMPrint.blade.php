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
        .empty { text-align: center; color: #666; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvm-header-main')
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 15%;">JV DATE</th>
                <th style="width: 18%;">JV NUMBER</th>
                <th style="width: 52%;">PARTICULARS</th>
                <th style="width: 15%;">BOOK DATE</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($body as $jvData)
                <tr class="{{ $loop->even ? 'alternate' : '' }}">
                    <td class="center">{{ empty($jvData['JvDate']) ? '-' : \Carbon\Carbon::parse($jvData['JvDate'])->format('m/d/Y') }}</td>
                    <td class="center">{{ $jvData['JvNum'] }}</td>
                    <td>{{ $jvData['Particulars'] }}</td>
                    <td class="center">{{ empty($jvData['BookDate']) ? '-' : \Carbon\Carbon::parse($jvData['BookDate'])->format('m/d/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">No journal vouchers prepared by branch found for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
