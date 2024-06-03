<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>
{{-- crmprint2 --}}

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



        @php
            // initialize
            $tempArName = '';
            $tempcontYear = '';
            $t_TrivBegBal = $t_TrivCaBegBal = $t_TrivSJ = $t_TrivCs = $t_TrivFp = $t_TrivDp = $t_TrivInst = $t_TrivAdj = $t_TrivCaBalAmt = $t_TrivEndBal = 0;
            $totalCtr = 0;
            $rowcounter = 0;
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
                    $disctr = count($myarray[$xdisarr]);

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
                @endif


                @if ($tempArName != $xArName)
                    <tr>
                        <td colspan='17' width=300 align='left'><u><b>{{ $xArName }}</b></u></td>
                    </tr>
                @endif

                {{-- if for disctr --}}
                @if ($disctr > 0)
                    <tr>
                        <td colspan='17' width=300 align='left'>
                            <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                                {{ number_format($xDevCost, 2) }}</b>
                        </td>
                    </tr>
                @endif
                {{-- endif for disctr --}}

                @if (!empty($myarray[$xdisarr]))
                    @foreach ($myarray[$xdisarr] as $rowcontract)
                        @php
                            $ctr++;
                            $xcontYear = $rowcontract['others'];
                            $xAreaName = $rowcontract['AreaName'];
                            $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                            $xContDate = $rowcontract['ContDate'];
                            $xTrivBegBal = $rowcontract['TrivBegBal'];
                            $xTrivCaBegBal = $rowcontract['TrivCaBegBal'];
                            $xTrivSJ = $rowcontract['TrivSJ'];
                            $xTrivCs = $rowcontract['TrivCs'];
                            $xTrivFp = $rowcontract['TrivFp'];
                            $xTrivDp = $rowcontract['TrivDp'];
                            $xTrivInst = $rowcontract['TrivInst'];
                            $xTrivAdj = $rowcontract['TrivAdj'];
                            $xTrivCaBalAmt = $rowcontract['TrivCaBalAmt'];
                            $xTrivEndBal = $rowcontract['TrivEndBal'];
                            $xContStatus = $rowcontract['ContStatus'];
                            $xDevCost = $rowcontract['DevCost'];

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

                            $modulo = $rowcounter % 2;
                        @endphp
                        @if ($modulo == 0)
                            <tr style='background-color:#EAEDED;'>
                            @else
                            <tr style='background-color:#F8F9F9;'>
                        @endif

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
