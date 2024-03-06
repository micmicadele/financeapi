<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CONTRACT RECEIVABLE MONITORING - PLAN</title>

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
        <div
            style="position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
        </div>
        <div
            style="text-align:center;position:absolute; width:328mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
            &nbsp;&nbsp;&nbsp;<b>CONTRACT RECEIVABLE MONITORING - PLAN</b>
        </div>
        <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:4mm;">
            <img src="eg_icon.png" width=250 height=70 />
        </div>
        </div>
        <br />
        <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:11mm; font-size:12px;">
            <b>{{ $header->branch_location }}</b>
        </div>
        {{-- <div
                style="position:absolute; width:80mm; height:5mm; text-align:right; right:0mm; top:14mm; font-size:11px;">
                {{ $header->branch_address }}
            </div> --}}

        <div style="position:absolute; left:5mm; top:26mm; font-size:11px">
            <b>As of {{ date('Y-m-d', strtotime($header->date_from)) }} -
                {{ date('Y-m-d', strtotime($header->date_to)) }}</b>
        </div>
        {{-- <div style="position:absolute; left:5mm; top:30mm; font-size:11px">
                <b>As of {{ $header->cutoff }}</b>
            </div> --}}

        <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:36mm;">
            <table cellspacing='0' cellpadding='0' border='1' style='font-size:11px;'>
                <tr>
                    <th rowspan='2' width='200' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Contract<br />Group
                    </th>
                    <th rowspan='2' width='70' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Contract<br />Type
                    </th>
                    <th colspan='7' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Beginning Balance
                    </th>
                    <th colspan='4' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Cash Receipt Journal
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Adjustment Entry
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Cancelled Amount
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Ending
                        Balance
                    </th>
                </tr>
                <tr>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Forward
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Recall
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Restruc
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Transfer
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Upgrd
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        Downgrd
                    </th>
                    <th rowspan='2' width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                        SJ
                    </th>
                    <th width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Cash</th>
                    <th width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>FP</th>
                    <th width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>DP</th>
                    <th width='68' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Inst</th>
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

        </div>

        @php
            // initialize
            $tempArName = '';
        @endphp

        <table style="font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:38mm;">
            <tr>
                <td colspan='16'><u><b>PER AREA</b></u></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            @foreach ($areaarray as $rowarea)
                @php
                    $xAreaName = $rowarea['AreaName'];
                @endphp

                @foreach ($myarray1[$xAreaName] as $rowcontract)
                    @php
                        $xType = $rowcontract['Type'];
                        $xBegBal = $rowcontract['BegBal'];
                        $xCaBegBal = $rowcontract['CaBegBal'];
                        $xReBegBal = $rowcontract['ReBegBal'];
                        $xTrBegBal = $rowcontract['TrBegBal'];
                        $xUpBegBal = $rowcontract['UpBegBal'];
                        $xDwBegBal = $rowcontract['DwBegBal'];
                        $xSJ = $rowcontract['SJ'];
                        $xCrjCs = $rowcontract['CrjCs'];
                        $xCrjFp = $rowcontract['CrjFp'];
                        $xCrjDp = $rowcontract['CrjDp'];
                        $xCrjInst = $rowcontract['CrjInst'];
                        $xAdjEntry = $rowcontract['AdjEntry'];
                        $xCaBalAmt = $rowcontract['CaBalAmt'];
                        $xEndBal = $rowcontract['EndBal'];

                        $gArea_BegBal += $xBegBal;
                        $gArea_CaBegBal += $xCaBegBal;
                        $gArea_ReBegBal += $xReBegBal;
                        $gArea_TrBegBal += $xTrBegBal;
                        $gArea_UpBegBal += $xUpBegBal;
                        $gArea_DwBegBal += $xDwBegBal;
                        $gArea_SJ += $xSJ;
                        $gArea_CrjCs += $xCrjCs;
                        $gArea_CrjFp += $xCrjFp;
                        $gArea_CrjDp += $xCrjDp;
                        $gArea_CrjInst += $xCrjInst;
                        $gArea_AdjEntry += $xAdjEntry;
                        $gArea_CaBalAmt += $xCaBalAmt;
                        $gArea_EndBal += $xEndBal;

                        if ($xType == 'LOT') {
                            $tArea_lot_BegBal += $xBegBal;
                            $tArea_lot_CaBegBal += $xCaBegBal;
                            $tArea_lot_ReBegBal += $xReBegBal;
                            $tArea_lot_TrBegBal += $xTrBegBal;
                            $tArea_lot_UpBegBal += $xUpBegBal;
                            $tArea_lot_DwBegBal += $xDwBegBal;
                            $tArea_lot_SJ += $xSJ;
                            $tArea_lot_CrjCs += $xCrjCs;
                            $tArea_lot_CrjFp += $xCrjFp;
                            $tArea_lot_CrjDp += $xCrjDp;
                            $tArea_lot_CrjInst += $xCrjInst;
                            $tArea_lot_AdjEntry += $xAdjEntry;
                            $tArea_lot_CaBalAmt += $xCaBalAmt;
                            $tArea_lot_EndBal += $xEndBal;
                        }

                        if ($xType == 'PLAN') {
                            $tArea_plan_BegBal += $xBegBal;
                            $tArea_plan_CaBegBal += $xCaBegBal;
                            $tArea_plan_ReBegBal += $xReBegBal;
                            $tArea_plan_TrBegBal += $xTrBegBal;
                            $tArea_plan_UpBegBal += $xUpBegBal;
                            $tArea_plan_DwBegBal += $xDwBegBal;
                            $tArea_plan_SJ += $xSJ;
                            $tArea_plan_CrjCs += $xCrjCs;
                            $tArea_plan_CrjFp += $xCrjFp;
                            $tArea_plan_CrjDp += $xCrjDp;
                            $tArea_plan_CrjInst += $xCrjInst;
                            $tArea_plan_AdjEntry += $xAdjEntry;
                            $tArea_plan_CaBalAmt += $xCaBalAmt;
                            $tArea_plan_EndBal += $xEndBal;
                        }

                        if ($xType == 'EPI') {
                            $tArea_epi_BegBal += $xBegBal;
                            $tArea_epi_CaBegBal += $xCaBegBal;
                            $tArea_epi_ReBegBal += $xReBegBal;
                            $tArea_epi_TrBegBal += $xTrBegBal;
                            $tArea_epi_UpBegBal += $xUpBegBal;
                            $tArea_epi_DwBegBal += $xDwBegBal;
                            $tArea_epi_SJ += $xSJ;
                            $tArea_epi_CrjCs += $xCrjCs;
                            $tArea_epi_CrjFp += $xCrjFp;
                            $tArea_epi_CrjDp += $xCrjDp;
                            $tArea_epi_CrjInst += $xCrjInst;
                            $tArea_epi_AdjEntry += $xAdjEntry;
                            $tArea_epi_CaBalAmt += $xCaBalAmt;
                            $tArea_epi_EndBal += $xEndBal;
                        }

                        if ($xBegBal == 0) {
                            $BexBegBalgBal = '';
                        }
                        if ($xCaBegBal == 0) {
                            $xCaBegBal = '';
                        }
                        if ($xReBegBal == 0) {
                            $xReBegBal = '';
                        }
                        if ($xTrBegBal == 0) {
                            $xTrBegBal = '';
                        }
                        if ($xUpBegBal == 0) {
                            $xUpBegBal = '';
                        }
                        if ($xDwBegBal == 0) {
                            $xDwBegBal = '';
                        }
                        if ($xSJ == 0) {
                            $xSJ = '';
                        }
                        if ($xCrjCs == 0) {
                            $xCrjCs = '';
                        }
                        if ($xCrjFp == 0) {
                            $xCrjFp = '';
                        }
                        if ($xCrjDp == 0) {
                            $xCrjDp = '';
                        }
                        if ($xCrjInst == 0) {
                            $xCrjInst = '';
                        }
                        if ($xAdjEntry == 0) {
                            $xAdjEntry = '';
                        }
                        if ($xCaBalAmt == 0) {
                            $xCaBalAmt = '';
                        }
                        if ($xEndBal == 0) {
                            $xEndBal = '';
                        }

                        $rowcounter++;

                        $modulo = $rowcounter % 2;
                    @endphp
                    @if ($modulo == 0)
                        <tr style='background-color:#EAEDED;'>
                        @else
                        <tr style='background-color:#F8F9F9;'>
                    @endif
                    @if ($tempArName != $xAreaName)
                        <td width=200 align='left'> {{ $xAreaName }}</td>
                    @else
                        <td width=200 align='left'>&nbsp;</td>
                    @endif

                    <td width=70 align='left'>{{ $xType }}</td>
                    <td width=68 align='right'>{{ number_format($xBegBal, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xCaBegBal, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xReBegBal, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xTrBegBal, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xUpBegBal, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xDwBegBal, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xSJ, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xCrjCs, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xCrjFp, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xCrjDp, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xCrjInst, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xAdjEntry, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xCaBalAmt, 2) }}</td>
                    <td width=68 align='right'>{{ number_format($xEndBal, 2) }}</td>

                    @php
                        $tempArName = $xAreaName;
                    @endphp
                @endforeach
            @endforeach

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
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
            </tr>
            <tr>
                <td colspan=2><b>TOTAL LOT</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_BegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_CaBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_ReBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_TrBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_UpBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_DwBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_SJ, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_CrjCs, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_CrjFp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_CrjDp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_CrjInst, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_AdjEntry, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_CaBalAmt, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_lot_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td colspan=2><b>TOTAL PLAN</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_BegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_CaBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_ReBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_TrBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_UpBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_DwBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_SJ, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_CrjCs, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_CrjFp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_CrjDp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_CrjInst, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_AdjEntry, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_CaBalAmt, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_plan_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td colspan=2><b>TOTAL EPI</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_BegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_CaBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_ReBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_TrBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_UpBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_DwBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_SJ, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_CrjCs, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_CrjFp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_CrjDp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_CrjInst, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_AdjEntry, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_CaBalAmt, 2) }}</b></td>
                <td align='right'><b>{{ number_format($tArea_epi_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan=2><b>GRAND TOTAL</b></td>
                <td align='right'><b>{{ number_format($gArea_BegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_CaBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_ReBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_TrBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_UpBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_DwBegBal, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_SJ, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_CrjCs, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_CrjFp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_CrjDp, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_CrjInst, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_AdjEntry, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_CaBalAmt, 2) }}</b></td>
                <td align='right'><b>{{ number_format($gArea_EndBal, 2) }}</b></td>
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
