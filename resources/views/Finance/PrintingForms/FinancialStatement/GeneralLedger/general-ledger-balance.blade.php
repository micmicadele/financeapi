<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title> {{ strtoupper($header['branch_details']->BrLoc) }} | GENERAL LEDGER BALANCE
    {{ strtoupper($header['cut_off_date']) }}
</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="50mm" height="8" backbottom="5mm" height="8" backleft="1mm" height="8" backright="1mm" height="8">

        @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-balance', [
    'header' => $header,
])

        @php
$tdebit = 0;
$tcredit = 0;
$row_count = 0;
$total_count = count($body);
        @endphp

        <table style="font-size:11px; position:relative; width:95%;left:5mm; height:7mm; left:5mm; top:25mm; color:#222;">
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
                                @endphp

                                @foreach ($body[$i] as $transaction)
                                    @php
            $debit = $transaction['debit'] ?? 0;
            $credit = $transaction['credit'] ?? 0;
            $x = floatval($debit + $credit);
                                    @endphp

                                    @if ($x != 0)
                                         <tr>
                                            <td width="15mm" style="text-align:left;">{{ $loop->iteration }}</td>
                                            <td width="30mm" style="text-align:left;">{{ $transaction['acctcode'] ?? '' }}</td>
                                            <td width="85mm" style="text-align:center;">{{ $transaction['acctname'] ?? '' }}</td>
                                            <td width="30mm" style="text-align:right;">{{ number_format($transaction['debit'] ?? 0, 2) }}</td>
                                            <td width="30mm" style="text-align:right;">{{ number_format($transaction['credit'] ?? 0, 2) }}</td>
                                        </tr>

                                        @php
                $subdebit += $debit;
                $subcredit += $credit;
                $y += $x;
                $cntr++;
                $row_count++;
                                        @endphp

                                    @endif

                                    @if ($row_count > 45 && $total_count != 45)
                                        @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-balance-page-cut', ['header' => $header])
                                        @php                $row_count = 0; @endphp
                                    @endif
                                @endforeach

                                @php
        $tdebit += $subdebit;
        $tcredit += $subcredit;
                                @endphp

                                @if ($y != 0)
                                    <tr>
                                        <td colspan="3">&nbsp;</td>
                                        <td>
                                            <hr />
                                        </td>
                                        <td>
                                            <hr />
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">&nbsp;</td>
                                        <td align="right"><b>Sub Total:</b></td>
                                        <td align="right"><b>{{ number_format($subdebit, 2) }}</b></td>
                                        <td align="right"><b>{{ number_format($subcredit, 2) }}</b></td>
                                        @if ($row_count > 45 && $total_count != 45)
                                        @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-balance-page-cut', ['header' => $header])
                                        @php                $row_count = 0; @endphp
                                    @endif
                                    </tr>
                                    <tr>
                                        <td colspan="5">&nbsp;</td>
                                    </tr>
                                @endif
                        @endfor

            @endif
                <tr>
                    <td colspan="3">&nbsp;</td>
                    <td align="right"><b>Total Debit:</b> {{ number_format($tdebit, 2) }}</td>
                    <td align="right"><b>Total Credit:</b> {{ number_format($tcredit, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="3"></td>
                    <td colspan="2">
                        <hr>
                    </td>
                </tr>
                <tr>
                    <td colspan="3">&nbsp;</td>
                    <td align="right"><b>Total Balance:</b></td>
                    <td align="right"><b>{{ number_format($tdebit - $tcredit, 2) }}</b></td>
                </tr>
        </table>
  @php
$row_count = 0;
        @endphp
        @include('Finance.components.page-footer', ['footer_remarks' => ''])
    </page>
</body>

</html>
