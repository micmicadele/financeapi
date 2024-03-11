<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CONTRACT RECEIVABLE MONITORING - SUMMARY</title>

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
    <page backtop="50mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:absolute; width:500mm; height:5mm; left:24mm; top:0mm; font-size:18px;'>
                <b>{{ $header->branch_location }}</b>
            </div>
            <div
                style='position:absolute; width:300mm; height:6mm; left:0mm; top:6mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='position:absolute; width:317mm; height:6mm; left:18mm; top:6mm; vertical-align:middle; background:#E3E3E3; font-size:16px; padding-left:30px;'>
                <b>CONTRACT RECEIVABLE MONITORING - SUMMARY</b>
            </div>
            <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
                Period From
                {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
            </div>

            <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
                <img src="eg_icon.png" width=70 height=70 />
            </div>

            <div
                style='position:absolute; width:50mm; height:7mm; right:0mm; top:12mm; font-size:16px; color:red; text-align:right;'>
                {{ $header->draft }}
            </div>

        </header>


        {{-- myarray1 --}}
        @php
            // kulang boss marvin
            $empname = '';
            $emppos = '';

            // initialize
            $tempArName = '';
            $tArea_lot_BegBal = $tArea_lot_CaBegBal = $tArea_lot_ReBegBal = $tArea_lot_TrBegBal = $tArea_lot_UpBegBal = $tArea_lot_DwBegBal = $tArea_lot_SJ = $tArea_lot_CrjCs = $tArea_lot_CrjFp = $tArea_lot_CrjDp = $tArea_lot_CrjInst = $tArea_lot_AdjEntry = $tArea_lot_CaBalAmt = $tArea_lot_EndBal = 0;
            $tArea_plan_BegBal = $tArea_plan_CaBegBal = $tArea_plan_ReBegBal = $tArea_plan_TrBegBal = $tArea_plan_UpBegBal = $tArea_plan_DwBegBal = $tArea_plan_SJ = $tArea_plan_CrjCs = $tArea_plan_CrjFp = $tArea_plan_CrjDp = $tArea_plan_CrjInst = $tArea_plan_AdjEntry = $tArea_plan_CaBalAmt = $tArea_plan_EndBal = 0;
            $tArea_epi_BegBal = $tArea_epi_CaBegBal = $tArea_epi_ReBegBal = $tArea_epi_TrBegBal = $tArea_epi_UpBegBal = $tArea_epi_DwBegBal = $tArea_epi_SJ = $tArea_epi_CrjCs = $tArea_epi_CrjFp = $tArea_epi_CrjDp = $tArea_epi_CrjInst = $tArea_epi_AdjEntry = $tArea_epi_CaBalAmt = $tArea_epi_EndBal = 0;
            $gArea_BegBal = $gArea_CaBegBal = $gArea_ReBegBal = $gArea_TrBegBal = $gArea_UpBegBal = $gArea_DwBegBal = $gArea_SJ = $gArea_CrjCs = $gArea_CrjFp = $gArea_CrjDp = $gArea_CrjInst = $gArea_AdjEntry = $gArea_CaBalAmt = $gArea_EndBal = 0;
        @endphp

        <table style="font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:10mm;">
            <tr>
                <th rowspan='2' width='50mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Contract<br />Group
                </th>
                <th rowspan='2' width='23mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Contract<br />Type
                </th>
                <th colspan='7' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Beginning Balance
                </th>
                <th colspan='4' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Cash Receipt Journal
                </th>
                <th rowspan='2' width='23mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Adjustment Entry
                </th>
                <th rowspan='2' width='23mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Cancelled Amount
                </th>
                <th rowspan='2' width='23mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Ending Balance
                </th>
            </tr>
            <tr>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Forward
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Recall
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Restruc
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Transfer
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Upgrd
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Downgrd
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    SJ
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Cash</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>FP</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>DP</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Inst</th>
            </tr>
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

                        $rowcounter++;
                        $modulo = $rowcounter % 2;
                    @endphp
                    @if ($modulo == 0)
                        <tr style='background-color:#EAEDED;'>
                        @else
                        <tr style='background-color:#F8F9F9;'>
                    @endif
                    @if ($tempArName != $xAreaName)
                        <td width="50mm" align='left'> {{ $xAreaName }}</td>
                    @else
                        <td width="50mm" align='left'>&nbsp;</td>
                    @endif

                    <td width="23mm" align='left'>{{ $xType }}</td>
                    <td width="17mm" align='right'>{{ number_format($xBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCaBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xReBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xTrBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xUpBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xDwBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xSJ, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjCs, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjFp, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjDp, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjInst, 2) }}</td>
                    <td width="23mm" align='right'>{{ number_format($xAdjEntry, 2) }}</td>
                    <td width="23mm" align='right'>{{ number_format($xCaBalAmt, 2) }}</td>
                    <td width="23mm" align='right'>{{ number_format($xEndBal, 2) }}</td>

                    @php
                        $tempArName = $xAreaName;
                    @endphp
                @endforeach
            @endforeach

            <tr>
                <td width="50mm">&nbsp;</td>
                <td width="23mm">&nbsp;</td>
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
                <td width="23mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="23mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="23mm" align='center' style='border-top: 4px double #333;'></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL LOT</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_lot_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_lot_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_lot_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_lot_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL PLAN</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_plan_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_plan_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_plan_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_plan_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL EPI</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tArea_epi_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_epi_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_epi_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tArea_epi_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td width="50mm"><b>GRAND TOTAL</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gArea_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gArea_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gArea_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gArea_EndBal, 2) }}</b></td>
            </tr>
        </table>


        <div style="page-break-after: always; "></div>


        {{-- this myarray2 --}}
        <table style='font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:0mm;'>
            <tr>
                <th rowspan='2' width='50mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Contract<br />Group
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Contract<br />Type
                </th>
                <th colspan='7' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Beginning Balance
                </th>
                <th colspan='4' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Cash Receipt Journal
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Adjustment Entry
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Cancelled Amount
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Ending Balance
                </th>
            </tr>
            <tr>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Forward
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Recall
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Restruc
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Transfer
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Upgrd
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Downgrd
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    SJ
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Cash</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>FP</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>DP</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Inst</th>
            </tr>
            <tr>
                <td colspan='16'><u><b>PER YEAR</b></u></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            @php
                // initialize
                $xType = '';
                $xCrjDp = $xCrjFp = $xCrjCs = 0;
                $xBegBal = $xCaBegBal = $xReBegBal = $xTrBegBal = $xUpBegBal = $xDwBegBal = $xSJ = $xCrjCs = $xCrjFp = $xCrjDp = $xCrjInst = $xAdjEntry = $xCaBalAmt = $xEndBal = 0;

                $tYear_lot_BegBal = $tYear_lot_CaBegBal = $tYear_lot_ReBegBal = $tYear_lot_TrBegBal = $tYear_lot_UpBegBal = $tYear_lot_DwBegBal = $xDwBegBal = $tYear_lot_SJ = $tYear_lot_CrjCs = $tYear_lot_CrjFp = $tYear_lot_CrjDp = $tYear_lot_CrjInst = $tYear_lot_AdjEntry = $tYear_lot_CaBalAmt = $tYear_lot_EndBal = 0;
                $tYear_plan_BegBal = $tYear_plan_CaBegBal = $tYear_plan_ReBegBal = $tYear_plan_TrBegBal = $tYear_plan_UpBegBal = $tYear_plan_DwBegBal = $tYear_plan_SJ = $tYear_plan_CrjCs = $tYear_plan_CrjFp = $tYear_plan_CrjDp = $tYear_plan_CrjInst = $tYear_plan_AdjEntry = $tYear_plan_CaBalAmt = $tYear_plan_EndBal = 0;
                $tYear_epi_BegBal = $tYear_epi_CaBegBal = $tYear_epi_ReBegBal = $tYear_epi_TrBegBal = $tYear_epi_UpBegBal = $tYear_epi_DwBegBal = $tYear_epi_SJ = $tYear_epi_CrjCs = $tYear_epi_CrjFp = $tYear_epi_CrjDp = $tYear_epi_CrjInst = $tYear_epi_AdjEntry = $tYear_epi_CaBalAmt = $tYear_epi_EndBal = 0;
                $gYear_BegBal = $gYear_CaBegBal = $gYear_ReBegBal = $gYear_TrBegBal = $gYear_UpBegBal = $gYear_DwBegBal = $gYear_SJ = $gYear_CrjCs = $gYear_CrjFp = $gYear_CrjDp = $gYear_CrjInst = $gYear_AdjEntry = $gYear_CaBalAmt = $gYear_EndBal = 0;
            @endphp
            @foreach ($yeararray as $rowyear)
                @php
                    // initialize
                    $xcontYear = $rowyear['contYear'];
                @endphp
                @if ($xcontYear && $myarray2)
                    @foreach ($myarray2[$xcontYear] as $rowcontract)
                        @php
                            $xType = $rowcontract['Type'] || '';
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

                            $gYear_BegBal += $xBegBal;
                            $gYear_CaBegBal += $xCaBegBal;
                            $gYear_ReBegBal += $xReBegBal;
                            $gYear_TrBegBal += $xTrBegBal;
                            $gYear_UpBegBal += $xUpBegBal;
                            $gYear_DwBegBal += $xDwBegBal;
                            $gYear_SJ += $xSJ;
                            $gYear_CrjCs += $xCrjCs;
                            $gYear_CrjFp += $xCrjFp;
                            $gYear_CrjDp += $xCrjDp;
                            $gYear_CrjInst += $xCrjInst;
                            $gYear_AdjEntry += $xAdjEntry;
                            $gYear_CaBalAmt += $xCaBalAmt;
                            $gYear_EndBal += $xEndBal;

                            if ($xType == 'LOT') {
                                $tYear_lot_BegBal += $xBegBal;
                                $tYear_lot_CaBegBal += $xCaBegBal;
                                $tYear_lot_ReBegBal += $xReBegBal;
                                $tYear_lot_TrBegBal += $xTrBegBal;
                                $tYear_lot_UpBegBal += $xUpBegBal;
                                $tYear_lot_DwBegBal += $xDwBegBal;
                                $tYear_lot_SJ += $xSJ;
                                $tYear_lot_CrjCs += $xCrjCs;
                                $tYear_lot_CrjFp += $xCrjFp;
                                $tYear_lot_CrjDp += $xCrjDp;
                                $tYear_lot_CrjInst += $xCrjInst;
                                $tYear_lot_AdjEntry += $xAdjEntry;
                                $tYear_lot_CaBalAmt += $xCaBalAmt;
                                $tYear_lot_EndBal += $xEndBal;
                            }

                            if ($xType == 'PLAN') {
                                $tYear_plan_BegBal += $xBegBal;
                                $tYear_plan_CaBegBal += $xCaBegBal;
                                $tYear_plan_ReBegBal += $xReBegBal;
                                $tYear_plan_TrBegBal += $xTrBegBal;
                                $tYear_plan_UpBegBal += $xUpBegBal;
                                $tYear_plan_DwBegBal += $xDwBegBal;
                                $tYear_plan_SJ += $xSJ;
                                $tYear_plan_CrjCs += $xCrjCs;
                                $tYear_plan_CrjFp += $xCrjFp;
                                $tYear_plan_CrjDp += $xCrjDp;
                                $tYear_plan_CrjInst += $xCrjInst;
                                $tYear_plan_AdjEntry += $xAdjEntry;
                                $tYear_plan_CaBalAmt += $xCaBalAmt;
                                $tYear_plan_EndBal += $xEndBal;
                            }

                            if ($xType == 'EPI') {
                                $tYear_epi_BegBal += $xBegBal;
                                $tYear_epi_CaBegBal += $xCaBegBal;
                                $tYear_epi_ReBegBal += $xReBegBal;
                                $tYear_epi_TrBegBal += $xTrBegBal;
                                $tYear_epi_UpBegBal += $xUpBegBal;
                                $tYear_epi_DwBegBal += $xDwBegBal;
                                $tYear_epi_SJ += $xSJ;
                                $tYear_epi_CrjCs += $xCrjCs;
                                $tYear_epi_CrjFp += $xCrjFp;
                                $tYear_epi_CrjDp += $xCrjDp;
                                $tYear_epi_CrjInst += $xCrjInst;
                                $tYear_epi_AdjEntry += $xAdjEntry;
                                $tYear_epi_CaBalAmt += $xCaBalAmt;
                                $tYear_epi_EndBal += $xEndBal;
                            }

                            $rowcounter++;
                            $modulo = $rowcounter % 2;
                        @endphp
                        @if ($modulo == 0)
                            <tr style='background-color:#EAEDED;'>
                            @else
                            <tr style='background-color:#F8F9F9;'>
                        @endif

                        @if ($tempcontYear != $xcontYear)
                            <td width="50mm" align='left'>{{ $xcontYear }}</td>
                        @else
                            <td width="50mm" align='left'>&nbsp;</td>
                        @endif

                        <td width="23mm" align='left'>{{ $xType }}</td>
                        <td width="17mm" align='right'>{{ number_format($xBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xCaBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xReBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xTrBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xUpBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xDwBegBal, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xSJ, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xCrjCs, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xCrjFp, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xCrjDp, 2) }}</td>
                        <td width="17mm" align='right'>{{ number_format($xCrjInst, 2) }}</td>
                        <td width="23mm" align='right'>{{ number_format($xAdjEntry, 2) }}</td>
                        <td width="23mm" align='right'>{{ number_format($xCaBalAmt, 2) }}</td>
                        <td width="23mm" align='right'>{{ number_format($xEndBal, 2) }}</td>
                        </tr>

                        @php
                            $tempcontYear = $xcontYear;
                        @endphp
                    @endforeach
                @endif
            @endforeach

            <tr>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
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
                <td width="50mm"><b>TOTAL LOT</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_lot_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_lot_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_lot_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_lot_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL PLAN</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_plan_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_plan_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_plan_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_plan_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL EPI</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tYear_epi_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_epi_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_epi_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tYear_epi_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td width="50mm"><b>GRAND TOTAL</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gYear_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gYear_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gYear_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gYear_EndBal, 2) }}</b></td>
            </tr>
        </table>

        <div style="page-break-after: always; "></div>

        {{-- myarray3 --}}
        @php
            // initialize
            $tempxdisAreaName = '';
            $rowcounter = 0;
            $CrjCs = 0;
            $tCombine_lot_CrjFp = 0;
            $tCombine_lot_CrjDp = 0;
            $tempContractYear = '';
            $gCombine_BegBal = $gCombine_CaBegBal = $gCombine_ReBegBal = $gCombine_TrBegBal = $gCombine_UpBegBal = $gCombine_DwBegBal = 0;
            $gCombine_SJ = $gCombine_CrjCs = $gCombine_CrjFp = $gCombine_CrjDp = $gCombine_CrjInst = $gCombine_AdjEntry = $gCombine_CaBalAmt = $gCombine_EndBal = 0;

            $xBegBal = $xCaBegBal = $xReBegBal = $xTrBegBal = $xUpBegBal = $xDwBegBal = $xSJ = $xCrjCs = $xCrjFp = $xCrjDp = $xCrjInst = $xAdjEntry = $xCaBalAmt = $xEndBal = 0;

            // added
            $tCombine_lot_BegBal = $tCombine_lot_CaBegBal = $tCombine_lot_CrjCs = $tCombine_lot_ReBegBal = $tCombine_lot_TrBegBal = $tCombine_lot_UpBegBal = $tCombine_lot_DwBegBal = $tCombine_lot_SJ = $tCombine_lot_CrjInst = $tCombine_lot_AdjEntry = $tCombine_lot_CaBalAmt = $tCombine_lot_EndBal = 0;
            $tCombine_plan_BegBal = $tCombine_plan_CaBegBal = $tCombine_plan_ReBegBal = $tCombine_plan_TrBegBal = $tCombine_plan_UpBegBal = $tCombine_plan_DwBegBal = $tCombine_plan_SJ = $tCombine_plan_CrjCs = $tCombine_plan_CrjFp = $tCombine_plan_CrjDp = $tCombine_plan_CrjInst = $tCombine_plan_AdjEntry = $tCombine_plan_CaBalAmt = $tCombine_plan_EndBal = 0;
            $tCombine_epi_BegBal = $tCombine_epi_CaBegBal = $tCombine_epi_ReBegBal = $tCombine_epi_TrBegBal = $tCombine_epi_UpBegBal = $tCombine_epi_DwBegBal = $tCombine_epi_SJ = $tCombine_epi_CrjCs = $tCombine_epi_CrjFp = $tCombine_epi_CrjDp = $tCombine_epi_CrjInst = $tCombine_epi_AdjEntry = $tCombine_epi_CaBalAmt = $tCombine_epi_EndBal = 0;
        @endphp


        <table style='font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:0mm;'>
            <tr>
                <th rowspan='2' width='50mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Contract<br />Group
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Contract<br />Type
                </th>
                <th colspan='7' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Beginning Balance
                </th>
                <th colspan='4' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Cash Receipt Journal
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Adjustment Entry
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Cancelled Amount
                </th>
                <th rowspan='2' width='23.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Ending Balance
                </th>
            </tr>
            <tr>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Forward
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Recall
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Restruc
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Transfer
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Upgrd
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    Downgrd
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    SJ
                </th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Cash</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>FP</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>DP</th>
                <th width='17mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>Inst</th>
            </tr>
            <tr>
                <td colspan='16'><u><b>PER YEAR AND AREA</b></u></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            @foreach ($combinearray as $rowc)
                @php
                    $xdisarr = $rowc['disarr'];
                    $arr = explode('^', $xdisarr);
                    $xdisContractYear = $arr[0];
                    $xdisAreaName = $arr[1];
                    $ctr = 0;
                    $disctr = count($myarray3[$xdisarr]);
                @endphp

                @if ($tempContractYear != $xdisContractYear)
                    <tr>
                        <td colspan='16' width=100 align='left'><b>{{ $xdisContractYear }}</b></td>
                    </tr>
                @endif

                @foreach ($myarray3[$xdisarr] as $rowcontract)
                    @php
                        $CrjCs += $xCrjCs;
                        $tCombine_lot_CrjFp += $xCrjFp;
                        $tCombine_lot_CrjDp += $xCrjDp;
                        $tCombine_lot_xType = $rowcontract['Type'] || '';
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

                        $gCombine_BegBal += $xBegBal;
                        $gCombine_CaBegBal += $xCaBegBal;
                        $gCombine_ReBegBal += $xReBegBal;
                        $gCombine_TrBegBal += $xTrBegBal;
                        $gCombine_UpBegBal += $xUpBegBal;
                        $gCombine_DwBegBal += $xDwBegBal;
                        $gCombine_SJ += $xSJ;
                        $gCombine_CrjCs += $xCrjCs;
                        $gCombine_CrjFp += $xCrjFp;
                        $gCombine_CrjDp += $xCrjDp;
                        $gCombine_CrjInst += $xCrjInst;
                        $gCombine_AdjEntry += $xAdjEntry;
                        $gCombine_CaBalAmt += $xCaBalAmt;
                        $gCombine_EndBal += $xEndBal;

                        if ($xType == 'LOT') {
                            $tCombine_lot_BegBal += $xBegBal;
                            $tCombine_lot_CaBegBal += $xCaBegBal;
                            $tCombine_lot_ReBegBal += $xReBegBal;
                            $tCombine_lot_TrBegBal += $xTrBegBal;
                            $tCombine_lot_UpBegBal += $xUpBegBal;
                            $tCombine_lot_DwBegBal += $xDwBegBal;
                            $tCombine_lot_SJ += $xSJ;
                            $tCombine_lot_CrjInst += $xCrjInst;
                            $tCombine_lot_AdjEntry += $xAdjEntry;
                            $tCombine_lot_CaBalAmt += $xCaBalAmt;
                            $tCombine_lot_EndBal += $xEndBal;
                        }

                        if ($xType == 'PLAN') {
                            $tCombine_plan_BegBal += $xBegBal;
                            $tCombine_plan_CaBegBal += $xCaBegBal;
                            $tCombine_plan_ReBegBal += $xReBegBal;
                            $tCombine_plan_TrBegBal += $xTrBegBal;
                            $tCombine_plan_UpBegBal += $xUpBegBal;
                            $tCombine_plan_DwBegBal += $xDwBegBal;
                            $tCombine_plan_SJ += $xSJ;
                            $tCombine_plan_CrjCs += $xCrjCs;
                            $tCombine_plan_CrjFp += $xCrjFp;
                            $tCombine_plan_CrjDp += $xCrjDp;
                            $tCombine_plan_CrjInst += $xCrjInst;
                            $tCombine_plan_AdjEntry += $xAdjEntry;
                            $tCombine_plan_CaBalAmt += $xCaBalAmt;
                            $tCombine_plan_EndBal += $xEndBal;
                        }

                        if ($xType == 'EPI') {
                            $tCombine_epi_BegBal += $xBegBal;
                            $tCombine_epi_CaBegBal += $xCaBegBal;
                            $tCombine_epi_ReBegBal += $xReBegBal;
                            $tCombine_epi_TrBegBal += $xTrBegBal;
                            $tCombine_epi_UpBegBal += $xUpBegBal;
                            $tCombine_epi_DwBegBal += $xDwBegBal;
                            $tCombine_epi_SJ += $xSJ;
                            $tCombine_epi_CrjCs += $xCrjCs;
                            $tCombine_epi_CrjFp += $xCrjFp;
                            $tCombine_epi_CrjDp += $xCrjDp;
                            $tCombine_epi_CrjInst += $xCrjInst;
                            $tCombine_epi_AdjEntry += $xAdjEntry;
                            $tCombine_epi_CaBalAmt += $xCaBalAmt;
                            $tCombine_epi_EndBal += $xEndBal;
                        }

                        $rowcounter++;
                        $modulo = $rowcounter % 2;
                    @endphp

                    @if ($modulo == 0)
                        <tr style='background-color:#EAEDED;'>
                        @else
                        <tr style='background-color:#F8F9F9;'>
                    @endif

                    @if ($tempxdisAreaName != $xdisAreaName)
                        <td width="50mm" align='left'>&nbsp;{{ $xdisAreaName }}</td>
                    @else
                        <td width="50mm" align='left'>&nbsp;</td>
                    @endif

                    <td width="23mm" align='left'>{{ $xType }}</td>
                    <td width="17mm" align='right'>{{ number_format($xBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCaBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xReBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xTrBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xUpBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xDwBegBal, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xSJ, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjCs, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjFp, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjDp, 2) }}</td>
                    <td width="17mm" align='right'>{{ number_format($xCrjInst, 2) }}</td>
                    <td width="23mm" align='right'>{{ number_format($xAdjEntry, 2) }}</td>
                    <td width="23mm" align='right'>{{ number_format($xCaBalAmt, 2) }}</td>
                    <td width="23mm" align='right'>{{ number_format($xEndBal, 2) }}</td>
                    </tr>
                    @php
                        $tempContractYear = $xdisContractYear;
                    @endphp
                @endforeach
            @endforeach

            <tr>
                <td width="50mm">&nbsp;</td>
                <td width="23mm">&nbsp;</td>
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
                <td width="23mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="23mm" align='center' style='border-top: 4px double #333;'></td>
                <td width="23mm" align='center' style='border-top: 4px double #333;'></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL LOT</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_lot_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_lot_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_lot_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_lot_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL PLAN</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_plan_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_plan_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_plan_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_plan_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td width="50mm"><b>TOTAL EPI</b></td>
                <td width="23mm"><b>&nbsp;</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($tCombine_epi_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_epi_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_epi_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($tCombine_epi_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>
            <tr>
                <td width="50mm"><b>GRAND TOTAL</b></td>
                <td width="23mm"><b></b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_BegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_CaBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_ReBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_TrBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_UpBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_DwBegBal, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_SJ, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_CrjCs, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_CrjFp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_CrjDp, 2) }}</b></td>
                <td width="17mm" align='right'><b>{{ number_format($gCombine_CrjInst, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gCombine_AdjEntry, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gCombine_CaBalAmt, 2) }}</b></td>
                <td width="23mm" align='right'><b>{{ number_format($gCombine_EndBal, 2) }}</b></td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>
                    <hr />
                </td>
            </tr>
            <tr>
                <td><b>{{ $empname }}</b></td>
            </tr>
            <tr>
                <td><b>{{ $emppos }}</b></td>
            </tr>
            <tr>
                <td>PREAPRED BY</td>
            </tr>
        </table>


        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'>
                        <b>{{ date('j-F Y h:i a') }}</b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        {{-- <strong class="page-number"></strong> --}}
                    </td>
                </tr>
            </table>
        </footer>

    </page>
</body>

</html>
