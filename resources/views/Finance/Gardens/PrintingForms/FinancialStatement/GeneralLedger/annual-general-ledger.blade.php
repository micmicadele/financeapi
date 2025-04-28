<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title> {{ strtoupper($header['branch_details']->BrLoc) }} | ANNUAL GENERAL LEDGER
    {{ strtoupper($header['dateFrom']) }}
</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 30px 25px 10px;
        }

        header {
            position: fixed;
            top: -20px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .page-break {
            page-break-after: always;
        }
        body {
            margin-bottom: 15mm;
        }
    </style>
</head>

<body>
    <page backtop="50mm" height="8" backbottom="5mm" height="8" backleft="1mm" height="8" backright="1mm"
        height="8">

        @php
            $tdebit = 0;
            $tcredit = 0;
            $row_count = 0;
            $total_count = count($body);
            $is_first_page = true;
        @endphp

            @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.GeneralLedger.components.annual-gl-header-main',
            [
                'header' => $header,
                'first' => $is_first_page,
            ]
        )
        <table style="font-size:11px; position:relative; width:80%; height:7mm; top:23mm;">
            @if (count($body) > 0)
                @php
                    $cntr = 1;
                    $tdebit = 0;
                    $tcredit = 0;
                    $row_count = 0;
                    $total_count = 0;
                @endphp

                @for ($i = 1; $i < 11; $i++)
                    @php
                        $subdebit = 0;
                        $subcredit = 0;
                        $y = 0;

                        /// Count Transactions length
                        $filteredTransactions = array_filter($body[$i], function ($transaction) {
                            $debit = $transaction['debit'] ?? 0;
                            $credit = $transaction['credit'] ?? 0;
                            return $debit != 0 || $credit != 0;
                        });
                        $transactionCount = count($filteredTransactions);
                    @endphp

                    @foreach ($body[$i] as $transaction)
                        @php
                            $debit = $transaction['debit'] ?? 0;
                            $credit = $transaction['credit'] ?? 0;
                            $x = floatval($debit + $credit);
                        @endphp

                        @if ($x != 0)
                            <tbody>
                                <tr>
                                    <td width="15mm" style="text-align:center;">{{ $loop->iteration }}</td>
                                    <td width="25mm" style="text-align:left;">{{ $transaction['acctcode'] ?? '' }}
                                    </td>
                                    <td width="95mm" style="text-align:left;">{{ $transaction['acctname'] ?? '' }}
                                    </td>
                                    <td width="30mm" style="text-align:right;">
                                        {{ number_format($transaction['debit'] ?? 0, 2) }}</td>
                                    <td width="30mm" style="text-align:right;">
                                        {{ number_format($transaction['credit'] ?? 0, 2) }}</td>
                                </tr>
                            </tbody>
                            @php
                                $subdebit += $debit;
                                $subcredit += $credit;
                                $y += $x;
                                $cntr++;
                                $row_count++;

                                $acctname = $transaction['acctname'] ?? '';
                                $extraRows = strlen($acctname) > 55 ? 1 : 0;
                                $row_count += $extraRows;
                            @endphp
                        @endif

                        @if ($row_count >= 50 && $row_count != 50)

                            @include(
                                'Finance.Gardens.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-balance-page-cut',
                                ['header' => $header, 'transaction' => $transactionCount]
                            )
                            @php                $row_count = 1; @endphp
                        @endif
                    @endforeach
                    <tr>
                        <td colspan="2">&nbsp;</td>
                        <td align="right"><b>Sub Total:</b></td>
                        <td align="right" style='border-top: solid black 1px'><b>{{ number_format($subdebit, 2) }}</b></td>
                        <td align="right" style='border-top: solid black 1px'<b>{{ number_format($subcredit, 2) }}</b></td>
                        @if ($row_count > 48 && $total_count)
                            @include(
                                'Finance.Gardens.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-balance-page-cut',
                                ['header' => $header, 'transaction' => $transactionCount]
                            )
                            @php
                                $row_count += 1;
                            @endphp
                        @endif
                    </tr>
                    @php
                        $tdebit += $subdebit;
                        $tcredit += $subcredit;
                        $row_count += 1;
                    @endphp
                @endfor
            @endif
            <tr>
                <td colspan="3" align="right"><b>Total:</b></td>
                <td colspan="3" align="right">
                    <b
                        style="margin-right: 20px;">{{ number_format($tdebit, 2) }}</b><b>{{ number_format($tcredit, 2) }}</b>
                </td>
            </tr>
        </table>
        @php
            $row_count = 1;
            $is_first_page = false;
        @endphp
        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'>
                        <b>{{ date('j-F Y h:i a') }}</b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
