<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $header['title'] }}</title>
    <style>
        @page { margin: 125px 24px 55px; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        header { position: fixed; top: -103px; left: 0; right: 0; }
        footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 20px; }
        .page-number:before { content: "Page: " counter(page); }
        .report-title { margin: 0 0 5px; font-family: Arial, sans-serif; font-size: 18px; font-weight: bold; }
        .report-branch { margin-bottom: 5px; font-family: Arial, sans-serif; font-size: 12px; text-transform: uppercase; }
        .report-period { font-family: Arial, sans-serif; font-size: 10px; }
        .report-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 16px; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; }
        .report-table th { padding: 7px 4px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 9px; }
        .report-table td { padding: 6px 4px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.5; overflow-wrap: break-word; }
        .alternate { background: #f7f8f9; }
        .account { text-align: center; font-size: 10px; }
        .amount { text-align: right; white-space: nowrap; }
        .total { font-weight: bold; background: #f0f2f4; }
        .total td { border-top: 2px solid #aeb7bf; }
        .empty { text-align: center; color: #666; padding: 16px; }
        .summary { page-break-before: always; }
        h2 { font-size: 13px; margin: 0 0 12px; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.scadvances-header-main')
    @php $grandDrTotal = 0; $grandCrTotal = 0; @endphp
    @forelse ($body as $account => $items)
        @php $subDrTotal = 0; $subCrTotal = 0; @endphp
        <table class="report-table">
            <thead>
                <tr><th colspan="5" class="account">{{ $account }}</th></tr>
                <tr>
                    <th style="width: 17%">{{ strtoupper($reference) }} NUMBER</th>
                    <th style="width: 14%">{{ strtoupper($reference) }} DATE</th>
                    <th style="width: 37%">PARTICULARS</th>
                    <th style="width: 16%">DEBIT</th>
                    <th style="width: 16%">CREDIT</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    @php
                        $subDrTotal += $item['debit']; $subCrTotal += $item['credit'];
                        $grandDrTotal += $item['debit']; $grandCrTotal += $item['credit'];
                    @endphp
                    <tr class="{{ $loop->even ? 'alternate' : '' }}">
                        <td>{{ $item[$reference . 'number'] }}</td>
                        <td>{{ empty($item[$reference . 'date']) ? '' : \Carbon\Carbon::parse($item[$reference . 'date'])->format('d-M Y') }}</td>
                        <td>{{ $item['particulars'] }}</td>
                        <td class="amount">{{ $item['debit'] == 0 ? '-' : number_format($item['debit'], 2) }}</td>
                        <td class="amount">{{ $item['credit'] == 0 ? '-' : number_format($item['credit'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="3" class="amount">SUB-TOTAL</td>
                    <td class="amount">{{ $subDrTotal == 0 ? '-' : number_format($subDrTotal, 2) }}</td>
                    <td class="amount">{{ $subCrTotal == 0 ? '-' : number_format($subCrTotal, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @empty
        <p class="empty">No advances found for this period.</p>
    @endforelse
    <table class="report-table">
        <tr class="total">
            <td style="width: 68%" class="amount">GRAND TOTAL</td>
            <td style="width: 16%" class="amount">{{ $grandDrTotal == 0 ? '-' : number_format($grandDrTotal, 2) }}</td>
            <td style="width: 16%" class="amount">{{ $grandCrTotal == 0 ? '-' : number_format($grandCrTotal, 2) }}</td>
        </tr>
    </table>
    @if (count($summary))
        <div class="summary">
            <h2>SUMMARY OF ACCOUNTS</h2>
            <table class="report-table">
                <thead><tr>
                    <th style="width: 18%">ACCOUNT CODE</th><th style="width: 50%">ACCOUNT TITLE</th>
                    <th style="width: 16%">DEBIT</th><th style="width: 16%">CREDIT</th>
                </tr></thead>
                <tbody>
                    @foreach ($summary as $item)
                        <tr class="{{ $loop->even ? 'alternate' : '' }}">
                            <td>{{ $item['acctcode'] }}</td><td>{{ $item['particulars'] }}</td>
                            <td class="amount">{{ $item['debit'] == 0 ? '-' : number_format($item['debit'], 2) }}</td>
                            <td class="amount">{{ $item['credit'] == 0 ? '-' : number_format($item['credit'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td colspan="2" class="amount">GRAND TOTAL</td>
                        <td class="amount">{{ $grandDrTotal == 0 ? '-' : number_format($grandDrTotal, 2) }}</td>
                        <td class="amount">{{ $grandCrTotal == 0 ? '-' : number_format($grandCrTotal, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</body>
</html>
