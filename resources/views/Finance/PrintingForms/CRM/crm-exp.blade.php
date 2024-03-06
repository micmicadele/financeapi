<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CONTRACT RECEIVABLE MONITORING - EXPANSION</title>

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
            <div style='position:absolute; width:500mm; height:5mm; left:24mm; top:0mm; font-size:18px;'>
                <b>{{ $header->branch_location }}</b>
            </div>
            <div
                style='position:absolute; width:300mm; height:6mm; left:0mm; top:6mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='position:absolute; width:320mm; height:6mm; left:15mm; top:6mm; vertical-align:middle; background:#E3E3E3; font-size:16px; padding-left:33px;'>
                <b>CONTRACT RECEIVABLE MONITORING - EXPANSION</b>
            </div>
            <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
                Period From
                {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
            </div>

            <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
                <img src="eg_icon.png" width=70 height=70 />
            </div>

            <div style='position:absolute; width:100mm; height:5mm; left:313mm; top:16mm; font-size:16px; color:red;'>
                {{ $header->draft }}
            </div>

            <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:24mm;">

                <table cellspacing='0' cellpadding='0' border='1' style='font-size:11px;'>
                    <tr>
                        <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Contract<br />Number
                        </th>
                        <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Contract<br />Date
                        </th>
                        <th colspan='7' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Beginning Balance
                        </th>
                        <th colspan='4' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Cash Receipt Journal
                        </th>
                        <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Adjustment Entry
                        </th>
                        <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Cancelled Amount
                        </th>
                        <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Ending Balance
                        </th>
                        <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                            Remarks
                        </th>
                    </tr>
                    <tr>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Forward</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Recall</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Restruc</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Transfer</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Upgrd</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Downgrd</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>SJ</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>FP</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>DP</th>
                        <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Inst
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        @php
            // initialize
            $tempArName = '';
            $tempcontYear = '';
            $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
            $g_BegBal = $g_CaBegBal = $g_ReBegBal = $g_TrBegBal = $g_UpBegBal = $g_DwBegBal = $g_SJ = $g_CrjCs = $g_CrjFp = $g_CrjDp = $g_CrjInst = $g_AdjEntry = $g_CaBalAmt = $g_EndBal = 0;
            $rowcounter = 0;
            $totalCtr = 0;
        @endphp

        <table border="1" style="font-size:9px; position:relative; width:328mm; height:7mm; left:0mm; top:25mm;">
            @foreach ($areaarray as $rowarea)
                @php
                    $xdisarr = $rowarea['disarr'];
                    $xarr = explode('^', $xdisarr);
                    $xArName = $xarr[0];
                    $xcontYear = $xarr[1];
                    $xDevCost = $xarr[2];
                    $ctr = 0;
                    $disctr = count($myarray[$xdisarr]);

                    $sub_BegBal = $sub_CaBegBal = $sub_ReBegBal = $sub_TrBegBal = $sub_UpBegBal = $sub_DwBegBal = $sub_SJ = $sub_CrjCs = $sub_CrjFp = $sub_CrjDp = $sub_CrjInst = $sub_AdjEntry = $sub_CaBalAmt = $sub_EndBal = 0;
                @endphp


                @if ($tempArName != $xArName && $totalCtr > 0)
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='15'>
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan='17'><b>{{ $tempArName }}</b></td>
                    </tr>
                    <tr>
                        <td width="24mm"><b>GROUP AREA TOTAL</b></td>
                        <td width="24mm"></td>
                        <td width="17mm" align='right'>{{ number_format($t_BegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_CaBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_ReBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_TrBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_UpBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_DwBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_SJ, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_CrjCs, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_CrjFp, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_CrjDp, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_CrjInst, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($t_AdjEntry, 2) }}</td>
                        <td width="24mm" align='right'>{{ number_format($t_CaBalAmt, 2) }}</td>
                        <td width="24mm" align='right'>{{ number_format($t_EndBal, 2) }}</td>
                        <td width="24mm" align='left'>&nbsp;</td>
                    </tr>
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='15'>
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan='17'>&nbsp;</td>
                    </tr>
                    <tr>
                        <td colspan='17'>&nbsp;</td>
                    </tr>
                    @php
                        $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
                    @endphp
                @endif

                @if ($tempArName != $xArName)
                    @if ($rowcounter == 0)
                        @php
                            $tempArName = $xArName;
                        @endphp
                        <tr>
                            <td colspan='17' width=300 align='left'><u><b>{{ $xArName }}</b></u></td>
                        </tr>
                    @endif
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
                            $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                            $xContDate = $rowcontract['ContDate'];
                            $xBegBal = $rowcontract['BegBal'] || 0;
                            $xCaBegBal = $rowcontract['CaBegBal'] || 0;
                            $xReBegBal = $rowcontract['ReBegBal'] || 0;
                            $xTrBegBal = $rowcontract['TrBegBal'] || 0;
                            $xUpBegBal = $rowcontract['UpBegBal'] || 0;
                            $xDwBegBal = $rowcontract['DwBegBal'] || 0;
                            $xSJ = $rowcontract['SJ'] || 0;
                            $xCrjCs = $rowcontract['CrjCs'] || 0;
                            $xCrjFp = $rowcontract['CrjFp'] || 0;
                            $xCrjDp = $rowcontract['CrjDp'] || 0;
                            $xCrjInst = $rowcontract['CrjInst'] || 0;
                            $xAdjEntry = $rowcontract['AdjEntry'] || 0;
                            $xCaBalAmt = $rowcontract['CaBalAmt'] || 0;
                            $xEndBal = $rowcontract['EndBal'] || 0;
                            $xContStatus = $rowcontract['ContStatus'] || 0;

                            $sub_BegBal += +$xBegBal;
                            $sub_CaBegBal += +$xCaBegBal;
                            $sub_ReBegBal += +$xReBegBal;
                            $sub_TrBegBal += +$xTrBegBal;
                            $sub_UpBegBal += +$xUpBegBal;
                            $sub_DwBegBal += +$xDwBegBal;
                            $sub_SJ += +$xSJ;
                            $sub_CrjCs += +$xCrjCs;
                            $sub_CrjFp += +$xCrjFp;
                            $sub_CrjDp += +$xCrjDp;
                            $sub_CrjInst += +$xCrjInst;
                            $sub_AdjEntry += +$xAdjEntry;
                            $sub_CaBalAmt += +$xCaBalAmt;
                            $sub_EndBal += +$xEndBal;

                            $t_BegBal += +$xBegBal;
                            $t_CaBegBal += +$xCaBegBal;
                            $t_ReBegBal += +$xReBegBal;
                            $t_TrBegBal += +$xTrBegBal;
                            $t_UpBegBal += +$xUpBegBal;
                            $t_DwBegBal += +$xDwBegBal;
                            $t_SJ += +$xSJ;
                            $t_CrjCs += +$xCrjCs;
                            $t_CrjFp += +$xCrjFp;
                            $t_CrjDp += +$xCrjDp;
                            $t_CrjInst += +$xCrjInst;
                            $t_AdjEntry += +$xAdjEntry;
                            $t_CaBalAmt += +$xCaBalAmt;
                            $t_EndBal += +$xEndBal;

                            $g_BegBal += +$xBegBal;
                            $g_CaBegBal += +$xCaBegBal;
                            $g_ReBegBal += +$xReBegBal;
                            $g_TrBegBal += +$xTrBegBal;
                            $g_UpBegBal += +$xUpBegBal;
                            $g_DwBegBal += +$xDwBegBal;
                            $g_SJ += +$xSJ;
                            $g_CrjCs += +$xCrjCs;
                            $g_CrjFp += +$xCrjFp;
                            $g_CrjDp += +$xCrjDp;
                            $g_CrjInst += +$xCrjInst;
                            $g_AdjEntry += +$xAdjEntry;
                            $g_CaBalAmt += +$xCaBalAmt;
                            $g_EndBal += +$xEndBal;

                            $rowcounter++;

                            $modulo = $rowcounter % 2;
                        @endphp
                        @if ($modulo == 0)
                            <tr style='background-color:#EAEDED;'>
                            @else
                            <tr style='background-color:#F8F9F9;'>
                        @endif

                        <td width=24mm align='center'>{{ $xContNumber }}</td>
                        <td width=24mm align='center'>{{ $xContDate }}</td>
                        <td width=17mm align='right'>{{ number_format($xBegBal, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xCaBegBal, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xReBegBal, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xTrBegBal, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xUpBegBal, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xDwBegBal, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xSJ, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xCrjCs, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xCrjFp, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xCrjDp, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xCrjInst, 2) }}</td>
                        <td width=17mm align='right'>{{ number_format($xAdjEntry, 2) }}</td>
                        <td width=24mm align='right'>{{ number_format($xCaBalAmt, 2) }}</td>
                        <td width=24mm align='right'>{{ number_format($xEndBal, 2) }}</td>
                        <td width=24mm align='left'>{{ $xContStatus }}</td>
                        </tr>

                        @if ($ctr % 35 == 0)
        </table>

        {{-- footer --}}
        <table style="width: 100%; border-top: solid 1px #000; bottom:0mm; position:fixed; height:6mm;">
            <tr>
                <td style="text-align: left; width: 50%; font-size:9px;"><b>Runs date:<?php echo date('j-F Y h:i a'); ?></b></td>
                <td style="text-align: right; width: 50%; font-size:9px;"><strong class="page-number"></strong>
                </td>
            </tr>
            </tr>
        </table>
        {{-- footer --}}

        <div style="page-break-after: always; "></div>

        <table style="font-size:9px; position:relative; width:328mm; height:7mm; left:0mm; top:0mm;">
            <tr>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Contract<br />Number
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Contract<br />Date
                </th>
                <th colspan='7' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Beginning
                    Balance
                </th>
                <th colspan='4' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash Receipt
                    Journal
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Adjustment
                    Entry
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Cancelled
                    Amount
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Ending Balance

                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Remarks
                </th>
            </tr>
            <tr>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Forward</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Recall</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Restruc</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Transfer</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Upgrd</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Downgrd</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>SJ</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>FP</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>DP</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Inst
                </th>
            </tr>
            @endif

            @if ($ctr >= $disctr)
                <tr>
                    <td colspan='2'></td>
                    <td colspan='15'>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width="24mm">
                        <b> SUB TOTAL({{ $xcontYear }})</b>
                    </td>
                    <td width="24mm" align='right'></td>
                    <td width="17mm" align='right'>{{ number_format($sub_BegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_CaBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_ReBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_TrBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_UpBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_DwBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_SJ, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_CrjCs, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_CrjFp, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_CrjDp, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($sub_CrjInst, 2) }}</td>
                    <td width="24mm" align='right'>{{ number_format($sub_AdjEntry, 2) }}</td>
                    <td width="24mm" align='right'>{{ number_format($sub_CaBalAmt, 2) }}</td>
                    <td width="24mm" align='right'>{{ number_format($sub_EndBal, 2) }}</td>
                    <td width="24mm" align='left'>&nbsp;</td>
                </tr>
                <tr>
                    <td colspan='17'>&nbsp;</td>
                </tr>
                <tr>
                    <td colspan='17'>&nbsp;</td>
                </tr>
                @php
                    $sub_BegBal = $sub_CaBegBal = $sub_ReBegBal = $sub_TrBegBal = $sub_UpBegBal = $sub_DwBegBal = $sub_SJ = $sub_CrjCs = $sub_CrjFp = $sub_CrjDp = $sub_CrjInst = $sub_AdjEntry = $sub_CaBalAmt = $sub_EndBal = 0;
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
                <td colspan='15'>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan='17'><b>{{ $tempArName }}</b></td>
            </tr>
            <tr>
                <td width="24mm"><b>GROUP AREA TOTAL</b></td>
                <td width="24mm"><b></b></td>
                <td width="17mm" align='right'>{{ number_format($t_BegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_CaBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_ReBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_TrBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_UpBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_DwBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_SJ, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_CrjCs, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_CrjFp, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_CrjDp, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_CrjInst, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($t_AdjEntry, 2) }}</td>
                <td width="24mm" align='right'>{{ number_format($t_CaBalAmt, 2) }}</td>
                <td width="24mm" align='right'>{{ number_format($t_EndBal, 2) }}</td>
                <td width="24mm" align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='2'></td>
                <td colspan='15'>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan='17'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='17'>&nbsp;</td>
            </tr>

            @if ($ctr >= $disctr)
        </table>

        {{-- footer --}}
        <table style="width: 100%; border-top: solid 1px #000; bottom:0mm; position:fixed; height:6mm;">
            <tr>
                <td style="text-align: left; width: 50%; font-size:9px;"><b>Runs date:<?php echo date('j-F Y h:i a'); ?></b></td>
                <td style="text-align: right; width: 50%; font-size:9px;"><strong class="page-number"></strong>
                </td>
            </tr>
            </tr>
        </table>
        {{-- footer --}}

        <div style="page-break-after: always; "></div>

        <table style="font-size:9px; position:relative; width:328mm; height:7mm; left:0mm; top:0mm;">
            <tr>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Contract<br />Number
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Contract<br />Date
                </th>
                <th colspan='7' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Beginning
                    Balance
                </th>
                <th colspan='4' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash Receipt
                    Journal
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Adjustment
                    Entry
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Cancelled
                    Amount
                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Ending Balance

                </th>
                <th rowspan='2' width='24mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>
                    Remarks
                </th>
            </tr>
            <tr>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Forward</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Recall</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Restruc</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Transfer</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Upgrd</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Downgrd</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>SJ</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Cash</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>FP</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>DP</th>
                <th width='17.6mm' height='16' style='text-align:center; ' bgcolor='#C0C0C0'>Inst
                </th>
            </tr>
            @endif

            <tr>
                <td width="24mm"><b>GRAND TOTAL</b></td>
                <td width="24mm"><b></b></td>
                <td width="17mm" align='right'>{{ number_format($g_BegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_CaBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_ReBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_TrBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_UpBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_DwBegBal, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_SJ, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_CrjCs, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_CrjFp, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_CrjDp, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_CrjInst, 2) }}</td>
                <td width="17mm" align='right'>{{ number_format($g_AdjEntry, 2) }}</td>
                <td width="24mm" align='right'>{{ number_format($g_CaBalAmt, 2) }}</td>
                <td width="24mm" align='right'>{{ number_format($g_EndBal, 2) }}</td>
                <td width="24mm" align='left'>&nbsp;</td>
                <td width="24mm" align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td width="24mm">&nbsp;</td>
                <td width="24mm">&nbsp;</td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="17mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="24mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="24mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="24mm" align='center' style='border-top: 4px double #333;'></td>
            </tr>
        </table>

        <footer>
            <table style="width:340mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
