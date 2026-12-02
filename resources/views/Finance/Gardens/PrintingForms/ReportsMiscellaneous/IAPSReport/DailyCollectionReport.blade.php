<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $header['title'] }}</title>
    <style>
        @page { margin: 110px 24px 55px; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        header { position: fixed; top: -88px; left: 0; right: 0; }
        footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 20px; }
        .page-number:before { content: "Page: " counter(page); }
        .report-title { margin: 0 0 5px; font-family: Arial, sans-serif; font-size: 20px; font-weight: bold; }
        .report-branch { margin-bottom: 5px; font-family: Arial, sans-serif; font-size: 14px; text-transform: uppercase; }
        .report-period { font-family: Arial, sans-serif; font-size: 11px; }
        .report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; }
        .report-table th { padding: 7px 3px; background: #e9edf0; border: 1px solid #c7cdd2; font-size: 9px; }
        .report-table td { padding: 6px 3px; border: 1px solid #dce0e3; vertical-align: top; line-height: 1.4; overflow-wrap: break-word; }
        .alternate { background: #f7f8f9; }
        .report-table .receipt-start td { border-top: 2px solid #bac3ca; }
        .report-table .total td { font-weight: bold; background: #e9edf0; border-top: 2px solid #aeb7bf; }
        .center { text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .empty { text-align: center; color: #666; }
        .summary { page-break-before: always; }
        .summary .report-table { font-size: 12px; }
        .summary .report-table th { font-size: 10px; }
        h2 { font-size: 15px; margin: 0 0 12px; }
        .collection-totals { width: 40%; margin-top: 18px; margin-left: auto; }
    </style>
</head>
<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.dcr-header-main')
    @php
        $amountText = static fn ($value) => round((float) $value, 2) == 0 ? '-' : number_format((float) $value, 2);
        $totals = array_fill_keys(['Cash', 'Full', 'Install', 'Downp', 'Evat', 'nDebit', 'nCredit'], 0);
    @endphp
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 6%;" rowspan="2">DATE</th>
                <th style="width: 7%;" rowspan="2">CONTRACT NUMBER</th>
                <th style="width: 16%;" rowspan="2">BUYER / CUSTOMER</th>
                <th style="width: 6%;" rowspan="2">OR NUMBER</th>
                <th style="width: 6%;" rowspan="2">CHECK NUMBER</th>
                <th style="width: 8%;" rowspan="2">CASH IN BANK</th>
                <th style="width: 7%;" rowspan="2">FULL PAYMENT</th>
                <th style="width: 7%;" rowspan="2">INSTALLMENT</th>
                <th style="width: 7%;" rowspan="2">DOWNPAYMENT</th>
                <th style="width: 6%;" rowspan="2">EVAT</th>
                <th style="width: 24%;" colspan="3">SUNDRIES</th>
            </tr>
            <tr><th>ACCT. CODE</th><th>DEBIT</th><th>CREDIT</th></tr>
        </thead>
        <tbody>
            @forelse ($body as $receipt)
                @php
                    foreach ($totals as $key => $value) { $totals[$key] += $receipt[$key]; }
                    $lineCount = max(1, count($receipt['AcctCode']), count($receipt['cDebit']), count($receipt['cCredit']));
                    $shade = $loop->even ? 'alternate' : '';
                @endphp
                @for ($line = 0; $line < $lineCount; $line++)
                    <tr class="{{ $shade }} {{ $line === 0 ? 'receipt-start' : '' }}">
                        <td class="center">{{ $line === 0 && !empty($receipt['Date']) ? \Carbon\Carbon::parse($receipt['Date'])->format('m/d/Y') : '' }}</td>
                        <td>{{ $line === 0 ? $receipt['ContractNumber'] : '' }}</td>
                        <td>{{ $line === 0 ? $receipt['Buyer'] : '' }}</td>
                        <td class="center">{{ $receipt['ORNum'] }}</td>
                        <td>{{ $line === 0 ? $receipt['CheckNum'] : '' }}</td>
                        @foreach (['Cash', 'Full', 'Install', 'Downp', 'Evat'] as $key)
                            <td class="amount">{{ $line === 0 ? $amountText($receipt[$key]) : '' }}</td>
                        @endforeach
                        <td>{{ $receipt['AcctCode'][$line] ?? '' }}</td>
                        <td class="amount">{{ $amountText($receipt['cDebit'][$line] ?? 0) }}</td>
                        <td class="amount">{{ $amountText($receipt['cCredit'][$line] ?? 0) }}</td>
                    </tr>
                @endfor
            @empty
                <tr><td colspan="13" class="empty">No collections found for this period.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="5" class="amount">GRAND TOTAL</td>
                @foreach (['Cash', 'Full', 'Install', 'Downp', 'Evat'] as $key)
                    <td class="amount">{{ $amountText($totals[$key]) }}</td>
                @endforeach
                <td></td>
                <td class="amount">{{ $amountText($totals['nDebit']) }}</td>
                <td class="amount">{{ $amountText($totals['nCredit']) }}</td>
            </tr>
        </tbody>
    </table>
    @if (count($body))
        <div class="summary">
            <h2>SUMMARY OF DEPOSITORY</h2>
            <table class="report-table">
                <thead><tr>
                    <th style="width: 18%;">GL CODE</th><th style="width: 50%;">DESCRIPTION</th>
                    <th style="width: 16%;">DEBIT</th><th style="width: 16%;">CREDIT</th>
                </tr></thead>
                <tbody>
                    @php $sumDr = 0; $sumCr = 0; @endphp
                    @foreach ($summary as $account)
                        @php $sumDr += $account['Debit']; $sumCr += $account['Credit']; @endphp
                        <tr class="{{ $loop->even ? 'alternate' : '' }}">
                            <td>{{ $account['GLCode'] }}</td><td>{{ $account['GLName'] }}</td>
                            <td class="amount">{{ $amountText($account['Debit']) }}</td>
                            <td class="amount">{{ $amountText($account['Credit']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total"><td colspan="2" class="amount">TOTAL</td>
                        <td class="amount">{{ $amountText($sumDr) }}</td><td class="amount">{{ $amountText($sumCr) }}</td>
                    </tr>
                </tbody>
            </table>
            <table class="report-table collection-totals">
                <tbody>
                    <tr><td>CASH</td><td class="amount">{{ $amountText($Amount->Amount ?? 0) }}</td></tr>
                    <tr><td>CHECK</td><td class="amount">{{ $amountText($Amount->ChkAmount ?? 0) }}</td></tr>
                    <tr class="total"><td>TOTAL COLLECTIONS</td><td class="amount">{{ $amountText(($Amount->Amount ?? 0) + ($Amount->ChkAmount ?? 0)) }}</td></tr>
                </tbody>
            </table>
        </div>
    @endif
</body>
</html>
