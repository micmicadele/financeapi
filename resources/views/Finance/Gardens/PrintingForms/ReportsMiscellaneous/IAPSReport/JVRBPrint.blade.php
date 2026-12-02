<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Journal Voucher Summary</title>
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
        .report-table .group-start td { border-top: 2px solid #aeb7bf; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
        .section { page-break-before: always; }
        .section-title { background: #f0f2f4; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvrb-header-main')
    @forelse ($body as $title => $data)
        @php
            $totalDebit = 0;
            $totalCredit = 0;
            $groups = $title == 'DIRECT COST' ? $data : ['' => $data];
        @endphp
        <table class="report-table {{ $loop->first ? '' : 'section' }}">
            <thead>
                @if ($title != 'First')
                    <tr><th colspan="4" class="section-title">{{ $title }}</th></tr>
                @endif
                <tr>
                    <th style="width: 18%;">ACCOUNT CODE</th>
                    <th style="width: 46%;">ACCOUNT NAME</th>
                    <th style="width: 18%;">DEBIT</th>
                    <th style="width: 18%;">CREDIT</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($groups as $group => $items)
                    @php
                        $subTotalDebit = 0;
                        $subTotalCredit = 0;
                    @endphp
                    @if ($group !== '')
                        <tr class="section-title"><td colspan="4">{{ $group }}</td></tr>
                    @endif
                    @forelse ($items as $item)
                        <tr class="{{ $loop->even ? 'alternate' : '' }}">
                            <td>{{ $item['AcctCode'] }}</td>
                            <td>{{ $item['AcctName'] }}</td>
                            <td class="amount">{{ $item['Debit'] == 0 ? '-' : number_format($item['Debit'], 2) }}</td>
                            <td class="amount">{{ $item['Credit'] == 0 ? '-' : number_format($item['Credit'], 2) }}</td>
                        </tr>
                        @php
                            $subTotalDebit += $item['Debit'];
                            $subTotalCredit += $item['Credit'];
                        @endphp
                    @empty
                        <tr><td colspan="4" class="empty">No entries in this section.</td></tr>
                    @endforelse
                    @if ($title == 'DIRECT COST')
                        <tr class="group-start">
                            <td colspan="2" class="amount"><strong>SUBTOTAL</strong></td>
                            <td class="amount">{{ $subTotalDebit == 0 ? '-' : number_format($subTotalDebit, 2) }}</td>
                            <td class="amount">{{ $subTotalCredit == 0 ? '-' : number_format($subTotalCredit, 2) }}</td>
                        </tr>
                    @endif
                    @php
                        $totalDebit += $subTotalDebit;
                        $totalCredit += $subTotalCredit;
                    @endphp
                @endforeach
                <tr class="group-start">
                    <td colspan="2" class="amount"><strong>TOTAL</strong></td>
                    <td class="amount"><strong>{{ $totalDebit == 0 ? '-' : number_format($totalDebit, 2) }}</strong></td>
                    <td class="amount"><strong>{{ $totalCredit == 0 ? '-' : number_format($totalCredit, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>
    @empty
        <p class="empty">No records found for this period.</p>
    @endforelse

    @foreach (['CONTRACT RECEIVABLES' => $data2, 'UNREALIZED GROSS PROFIT' => $data3] as $section => $summaries)
        <table class="report-table section">
            <thead>
                <tr><th colspan="3">{{ $section }}</th></tr>
                <tr><th style="width: 40%;">YEAR</th><th style="width: 30%;">DEBIT</th><th style="width: 30%;">CREDIT</th></tr>
            </thead>
            <tbody>
                @forelse ($summaries as $title => $years)
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp
                    <tr class="section-title"><td colspan="3">{{ $title }}</td></tr>
                    @foreach ($years as $year)
                        <tr>
                            <td class="center">{{ $year['Year'] }}</td>
                            <td class="amount">{{ $year['Debit'] == 0 ? '-' : number_format($year['Debit'], 2) }}</td>
                            <td class="amount">{{ $year['Credit'] == 0 ? '-' : number_format($year['Credit'], 2) }}</td>
                        </tr>
                        @php
                            $totalDebit += $year['Debit'];
                            $totalCredit += $year['Credit'];
                        @endphp
                    @endforeach
                    <tr class="group-start">
                        <td class="amount"><strong>TOTAL</strong></td>
                        <td class="amount"><strong>{{ $totalDebit == 0 ? '-' : number_format($totalDebit, 2) }}</strong></td>
                        <td class="amount"><strong>{{ $totalCredit == 0 ? '-' : number_format($totalCredit, 2) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">No records found for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>
