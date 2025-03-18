<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title> {{ strtoupper($header['branch_details']->BrLoc) }} | GENERAL LEDGER TRANSACTIONS
    {{ strtoupper($header['cut_off_date']) }}
</title>


<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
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

        @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-main', [
    'header' => $header,
])

        @php
            // initialize
            $chars = 0;
            $row_count = 0;
            $tempcode = '';
            $tbalance = 0;
            $crbdebit = 0;
            $total_count = count($body);
        @endphp

        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;">

            @if (count($body) > 0)
                    @foreach ($body as $row2)
                            @php
                                $refno = $row2['refno'];
                                $refdate = $row2['refdate'];
                                $acctcode = $row2['acctcode'];
                                $acctname = $row2['acctname'];
                                $particulars = $row2['particulars'];
                                $debit = 200;
                                $credit = $row2['credit'] != '-' ? floatval($row2['credit']) : 0;
                                $begbalance = $row2['begbalance'] != '-' ? floatval($row2['begbalance']) : 0;

                                $chars = strlen($particulars);

                                if ($begbalance == 0 && $debit == 0) {
                                    $balance = $credit;
                                }
                                if ($tempcode != $acctcode) {
                                    $xbegbalance = $begbalance;
                                }
                                if (substr($acctcode, 0, 3) >= '200' && substr($acctcode, 0, 3) <= '400') {
                                    $balance = floatval($xbegbalance + $credit - $debit);
                                } else {
                                    $balance = floatval($debit + $xbegbalance - $credit);
                                }
                                $xbegbalance = $balance;

                                // insert upon printing, check legacy

                            @endphp


                            @if ($tempcode != $acctcode)
                                <tr>
                                    <td colspan=7><b>{{ $acctcode }} - {{ $acctname }} {{ $row_count }}</b></td>
                                </tr>

                                @php            $row_count += 1; @endphp
                            @endif

                            @if ($particulars == 'ENDING BALANCE')
                                @if ($acctcode == '200 100' && $crbdebit > 0)
                                    @php
                                        $balance = floatval($balance - $crbdebit);
                                        $crbdebit = floatval($crbdebit);
                                    @endphp

                                    <tr>
                                        <td width="24mm" height="10">&nbsp;</td>
                                        <td width="25mm" height="10" align="left">-</td>
                                        <td width="25mm" height="10" align="center">-</td>
                                        <td width="60mm" height="10" align="left">TOTAL AMOUNT FROM CASH REGISTRY BOOK
                                        </td>
                                        <td width="21mm" height="10" align="right">
                                            {{ $crbdebit ? number_format($crbdebit, 2) : '-' }}
                                        </td>
                                        <td width="21mm" height="10" align="right">&nbsp;</td>
                                        <td width="21mm" height="10" align="right">
                                            {{ $balance ? number_format($balance, 2) : '-' }}
                                        </td>
                                    </tr>

                                    @php                $row_count += 1; @endphp
                                @endif

                                <tr>
                                    <td width="24mm" height="10">&nbsp;</td>
                                    <td width="25mm" height="10" align="left">&nbsp;</td>
                                    <td width="25mm" height="10" align="center">&nbsp;</td>
                                    <td width="60mm" height="10" align="right">
                                        <b>{{ $acctcode }} - {{ $particulars }}</b>
                                    </td>
                                    <td width="21mm" height="10" align="right">&nbsp;</td>
                                    <td width="21mm" height="10" align="right">&nbsp;</td>
                                    <td width="21mm" height="10" align="right">
                                        <b>{{ $balance ? number_format($balance, 2) : '-' }}</b>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="7">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td colspan="7"> &nbsp; </td>
                                </tr>

                                @php            $row_count += 2; @endphp
                            @else
                                <tr>
                                    <td width="24mm" height="10">&nbsp;</td>
                                    <td width="25mm" height="10" align="left">{{ $refno }}</td>
                                    <td width="25mm" height="10" align="center">{{ $refdate }}</td>";
                                    @if ($particulars == 'BEGINNING BALANCE')
                                        <td width="60mm" height="10" align="right">
                                            <b>{{ $particulars }}</b>
                                        </td>
                                    @else
                                        <td width="60mm" height="10" align="left">{{ $particulars }}</td>
                                    @endif
                                    <td width="21mm" height="10" align="right">
                                        {{ $debit ? number_format($debit, 2) : '-' }}
                                    </td>
                                    <td width="21mm" height="10" align="right">
                                        {{ $credit ? number_format($credit, 2) : '-' }}
                                    </td>
                                    <td width="21mm" height="10" align="right">
                                        {{ $balance ? number_format($balance, 2) : '-' }}
                                    </td>
                                </tr>
                            @endif

                            @if ($row_count > 48 && $total_count != 48)
                                @include(
                                    'Finance.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-page-cut',
                                    ['header' => $header]
                                )

                                @php
                                $row_count = 0;
                                 @endphp
                            @endif

                            @php
                                $tbalance += floatval($balance);
                                $tempcode = $acctcode;

                                if ($chars > 60) {
                                    $row_count += 2;
                                } elseif ($chars > 30) {
                                    $row_count += 1;
                                }

                                $row_count++;
                            @endphp
                    @endforeach
            @endif

            <tr>
                <td colspan="3"></td>
                <td colspan="4">
                    <hr>
                </td>
            </tr>
            <tr>
                <td colspan="3">&nbsp;</td>
                <td align="right"><b>TOTAL ENDING BALANCE:</b></td>
                <td colspan="3" align="right"><b>{{ number_format($tbalance, 2) }}</b></td>
            </tr>
        </table>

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
