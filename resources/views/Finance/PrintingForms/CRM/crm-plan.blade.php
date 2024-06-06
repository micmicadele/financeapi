<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title> CRM PLAN</title>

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
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style="position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
            </div>

            <div
                style="text-align:center;position:absolute; width:330mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
                &nbsp;&nbsp;&nbsp;<b>CONTRACT RECEIVABLE MONITORING - LOT</b>
            </div>

            <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:6mm;">
                <img src="eg_logo.png" width=250 height=60 />
            </div>

            <br />

            <div
                style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:8mm; font-size:12px;">
                <b>{{ $header->branch_location }}</b>
            </div>

            <div style="position:absolute; text-align:right; right:5mm; top:20mm; font-size:11px">
                <b>As of {{ date('Y-m-d', strtotime($header->date_from)) }} -
                    {{ date('Y-m-d', strtotime($header->date_to)) }}</b>
            </div>

            <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:20mm;">
                <tr>
                    <th rowspan='2' width='70' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Contract<br />Number</th>
                    <th rowspan='2' width='70' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Contract<br />Date</th>
                    <th colspan='3' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Beginning Balance
                    </th>
                    <th colspan='4' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Cash Receipt
                        Journal</th>
                    <th rowspan='2' width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Adjustment Entry</th>
                    <th rowspan='2' width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Cancelled Amount</th>
                    <th rowspan='2' width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Ending Balance</th>
                    <th rowspan='2' width='145' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Remarks</th>
                </tr>
                <tr>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Forward</th>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                        Recall</th>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>SJ
                    </th>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Cash</th>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>FP</th>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>DP</th>
                    <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Inst</th>
                </tr>
            </table>
        </header>

        @php
            // initialize
            $tempArName = '';
            $tempcontYear = '';

            $totalCtr = 0;
            $rowcounter = 0;

            $t_TrivBegBal = $t_TrivCaBegBal = $t_TrivSJ = $t_TrivCs = $t_TrivFp = $t_TrivDp = $t_TrivInst = $t_TrivAdj = $t_TrivCaBalAmt = $t_TrivEndBal = 0;
            $g_TrivBegBal = $g_TrivCaBegBal = $g_TrivSJ = $g_TrivCs = $g_TrivFp = $g_TrivDp = $g_TrivInst = $g_TrivAdj = $g_TrivCaBalAmt = $g_TrivEndBal = 0;
        @endphp

        <table style="font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:38mm;">
            @foreach ($areaarray as $rowarea)
                @php
                    $xdisarr = $rowarea['disarr'];
                    $xarr = explode('^', $xdisarr);
                    $xArName = $xarr[0];
                    $xcontYear = $xarr[1];
                    $xDevCost = $xarr[2];
                    $ctr = 0;
                    $disctr = !empty($myarray[$xdisarr]) ? count($myarray[$xdisarr]) : 0;

                    $sub_TrivBegBal = $sub_TrivCaBegBal = $sub_TrivSJ = $sub_TrivCs = $sub_TrivFp = $sub_TrivDp = $sub_TrivInst = $sub_TrivAdj = $sub_TrivCaBalAmt = $sub_TrivEndBal = 0;
                @endphp

                {{-- <pre>{{ print_r($disctr) }}</pre> --}}

                @if ($tempArName != $xArName && $totalCtr > 0)
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='10'>
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan='13'><b>{{ $tempArName }}</b></td>
                    </tr>
                    <tr>
                        <td colspan='2'><b>GROUP AREA TOTAL</b></td>
                        <td align='right'>{{ number_format($t_TrivBegBal, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivCaBegBal, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivSJ, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivCs, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivFp, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivDp, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivInst, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivAdj, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivCaBalAmt, 2) }}</td>
                        <td align='right'>{{ number_format($t_TrivEndBal, 2) }}</td>
                        <td align='left'>&nbsp;</td>
                    </tr>
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='10'>
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan='13'>&nbsp;</td>
                    </tr>
                    <tr>
                        <td colspan='13'>&nbsp;</td>
                    </tr>
                    @php
                        $t_TrivBegBal = $t_TrivCaBegBal = $t_TrivSJ = $t_TrivCs = $t_TrivFp = $t_TrivDp = $t_TrivInst = $t_TrivAdj = $t_TrivCaBalAmt = $t_TrivEndBal = 0;
                    @endphp
        </table>

        <div style="page-break-after: always; "></div>

        <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:20mm;">
            <tr>
                <th rowspan='2' width='70' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Contract<br />Number</th>
                <th rowspan='2' width='70' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Contract<br />Date</th>
                <th colspan='3' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Beginning Balance
                </th>
                <th colspan='4' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Cash Receipt
                    Journal</th>
                <th rowspan='2' width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Adjustment Entry</th>
                <th rowspan='2' width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Cancelled Amount</th>
                <th rowspan='2' width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Ending Balance</th>
                <th rowspan='2' width='145' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Remarks</th>
            </tr>
            <tr>
                <th  width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Forward</th>
                <th  width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>
                    Recall</th>
                <th  width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>SJ
                </th>
                <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Cash</th>
                <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>FP</th>
                <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>DP</th>
                <th width='68' height='16' style='text-align: center;' bgcolor='#C0C0C0'>Inst</th>
            </tr>
            @endif


            @if ($tempArName != $xArName)
                <tr>
                    <td colspan='17' width=300 align='left'><u><b>{{ $xArName }}</b></u></td>
                </tr>
            @endif

            @if ($disctr > 0)
                <tr>
                    <td colspan='17' width=300 align='left'>
                        <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                            {{ number_format($xDevCost, 2) }}</b>
                    </td>
                </tr>
            @endif

            @if (!empty($myarray[$xdisarr]))
                @foreach ($myarray[$xdisarr] as $rowcontract)
                    @php
                        $ctr++;
                        $xcontYear = 'asd';
                        $xAreaName = $rowcontract['AreaName'];
                        $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                        $xContDate = floatval($rowcontract['ContDate']) ?? 0;
                        $xTrivBegBal = floatval($rowcontract['TrivBegBal']) ?? 0;
                        $xTrivCaBegBal = floatval($rowcontract['TrivCaBegBal']) ?? 0;
                        $xTrivSJ = floatval($rowcontract['TrivSJ']) ?? 0;
                        $xTrivCs = floatval($rowcontract['TrivCs']) ?? 0;
                        $xTrivFp = floatval($rowcontract['TrivFp']) ?? 0;
                        $xTrivDp = floatval($rowcontract['TrivDp']) ?? 0;
                        $xTrivInst = floatval($rowcontract['TrivInst']) ?? 0;
                        $xTrivAdj = floatval($rowcontract['TrivAdj']) ?? 0;
                        $xTrivCaBalAmt = floatval($rowcontract['TrivCaBalAmt']) ?? 0;
                        $xTrivEndBal = floatval($rowcontract['TrivEndBal']) ?? 0;
                        $xContStatus = floatval($rowcontract['ContStatus']) ?? 0;
                        $xDevCost = floatval($rowcontract['DevCost']) ?? 0;

                        $sub_TrivBegBal += $xTrivBegBal;
                        $sub_TrivCaBegBal += $xTrivCaBegBal;
                        $sub_TrivSJ += $xTrivSJ;
                        $sub_TrivCs += $xTrivCs;
                        $sub_TrivFp += $xTrivFp;
                        $sub_TrivDp += $xTrivDp;
                        $sub_TrivInst += $xTrivInst;
                        $sub_TrivAdj += $xTrivAdj;
                        $sub_TrivCaBalAmt += $xTrivCaBalAmt;
                        $sub_TrivEndBal += $xTrivEndBal;

                        $t_TrivBegBal += $xTrivBegBal;
                        $t_TrivCaBegBal += $xTrivCaBegBal;
                        $t_TrivSJ += $xTrivSJ;
                        $t_TrivCs += $xTrivCs;
                        $t_TrivFp += $xTrivFp;
                        $t_TrivDp += $xTrivDp;
                        $t_TrivInst += $xTrivInst;
                        $t_TrivAdj += $xTrivAdj;
                        $t_TrivCaBalAmt += $xTrivCaBalAmt;
                        $t_TrivEndBal += $xTrivEndBal;

                        $g_TrivBegBal += $xTrivBegBal;
                        $g_TrivCaBegBal += $xTrivCaBegBal;
                        $g_TrivSJ += $xTrivSJ;
                        $g_TrivCs += $xTrivCs;
                        $g_TrivFp += $xTrivFp;
                        $g_TrivDp += $xTrivDp;
                        $g_TrivInst += $xTrivInst;
                        $g_TrivAdj += $xTrivAdj;
                        $g_TrivCaBalAmt += $xTrivCaBalAmt;
                        $g_TrivEndBal += $xTrivEndBal;

                        $rowcounter++;
                    @endphp

                    <tr>
                        <td width=70 align='center'>{{ $xContNumber }}</td>
                        <td width=70 align='center'>{{ $xContDate }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivBegBal, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivCaBegBal, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivSJ, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivCs, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivFp, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivDp, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivInst, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivAdj, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivCaBalAmt, 2) }}</td>
                        <td width=68 align='right'>{{ number_format($xTrivEndBal, 2) }}</td>
                        <td width=145 align='left'>{{ $xContStatus }}</td>
                    </tr>

                    @if ($ctr % 35 == 0)
                        {{-- page break here --}}
                    @endif

                    @if ($ctr >= $disctr)
                        <tr>
                            <td colspan='2'></td>
                            <td colspan='10'>
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td colspan='2'><b>SUB TOTAL</b></td>
                            <td align='right'>{{ number_format($sub_TrivBegBal, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivCaBegBal, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivSJ, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivCs, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivFp, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivDp, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivInst, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivAdj, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivCaBalAmt, 2) }}</td>
                            <td align='right'>{{ number_format($sub_TrivEndBal, 2) }}</td>
                            <td align='left'>&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan='13'>&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan='13'>&nbsp;</td>
                        </tr>
                        @php
                            $sub_TrivBegBal = $sub_TrivCaBegBal = $sub_TrivSJ = $sub_TrivCs = $sub_TrivFp = $sub_TrivDp = $sub_TrivInst = $sub_TrivAdj = $sub_TrivCaBalAmt = $sub_TrivEndBal = 0;
                        @endphp
                    @endif
                    @php
                        $tempcontYear = $xcontYear;
                    @endphp
                @endforeach
            @endif

            @php
                $totalCtr++;
                $tempArName = $xArName;
            @endphp
            @endforeach

            <tr>
                <td colspan='2'></td>
                <td colspan='10'>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan='13'><b>{{ $tempArName }}</b></td>
            </tr>
            <tr>
                <td colspan='2'><b>GROUP AREA TOTAL</b></td>
                <td align='right'>{{ number_format($t_TrivBegBal, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivCaBegBal, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivSJ, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivCs, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivFp, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivDp, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivInst, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivAdj, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivCaBalAmt, 2) }}</td>
                <td align='right'>{{ number_format($t_TrivEndBal, 2) }}</td>
                <td align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='2'></td>
                <td colspan='10'>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan='13'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='13'>&nbsp;</td>
            </tr>


            {{-- GRAND TOTAL --}}
            <tr>
                <td colspan='2'><b>GRAND TOTAL</b></td>
                <td align='right'>{{ number_format($g_TrivBegBal, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivCaBegBal, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivSJ, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivCs, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivFp, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivDp, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivInst, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivAdj, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivCaBalAmt, 2) }}</td>
                <td align='right'>{{ number_format($g_TrivEndBal, 2) }}</td>
                <td align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='2'>&nbsp;</td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
            </tr>
        </table>

        <footer>
            <table style="width:340mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        {{-- <strong class="page-number"></strong> --}}
                    </td>
                </tr>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
