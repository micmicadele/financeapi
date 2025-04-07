<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }} </title>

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

        @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-main', [
            'header' => $header,
        ])

        @php
            // initialize
            $tempArName = '';
            $tempcontYear = '';
            $totalCtr = 0;
            $rowcounter = 0;
            $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
            $g_BegBal = $g_CaBegBal = $g_ReBegBal = $g_TrBegBal = $g_UpBegBal = $g_DwBegBal = $g_SJ = $g_CrjCs = $g_CrjFp = $g_CrjDp = $g_CrjInst = $g_AdjEntry = $g_CaBalAmt = $g_EndBal = 0;
        @endphp

        <table style="font-size:10px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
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
                    @if ($rowcounter >= 28 && $rowcounter != 0)
                        @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-page-cut', [
                            'header' => $header,
                        ])
                        @php $rowcounter = 0 @endphp
                    @endif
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
                        <td colspan="2"><b>GROUP AREA TOTAL</b></td>
                        <td width="16mm" align='right'>{{ $t_BegBal ? number_format($t_BegBal, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_CaBegBal ? number_format($t_CaBegBal, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_ReBegBal ? number_format($t_ReBegBal, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_TrBegBal ? number_format($t_TrBegBal, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_UpBegBal ? number_format($t_UpBegBal, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_DwBegBal ? number_format($t_DwBegBal, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_SJ ? number_format($t_SJ, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_CrjCs ? number_format($t_CrjCs, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_CrjFp ? number_format($t_CrjFp, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_CrjDp ? number_format($t_CrjDp, 2) : '-' }}</td>
                        <td width="16mm" align='right'>{{ $t_CrjInst ? number_format($t_CrjInst, 2) : '-' }}</td>
                        <td width="21mm" align='right'>{{ $t_AdjEntry ? number_format($t_AdjEntry, 2) : '-' }}</td>
                        <td width="21mm" align='right'>{{ $t_CaBalAmt ? number_format($t_CaBalAmt, 2) : '-' }}</td>
                        <td width="21mm" align='right'>{{ $t_EndBal ? number_format($t_EndBal, 2) : '-' }}</td>
                        <td width="21mm" align='left'>&nbsp;</td>
                    </tr>
                    <tr>
                        <td colspan='2'></td>
                        <td colspan='15'>
                            <hr />
                        </td>
                    </tr>

                    @php
                        $t_BegBal = $t_CaBegBal = $t_ReBegBal = $t_TrBegBal = $t_UpBegBal = $t_DwBegBal = $t_SJ = $t_CrjCs = $t_CrjFp = $t_CrjDp = $t_CrjInst = $t_AdjEntry = $t_CaBalAmt = $t_EndBal = 0;
                        $rowcounter += 6;
                    @endphp
                @endif

                @if ($tempArName != $xArName)
                    @if ($rowcounter == 0)
                        @php $tempArName = $xArName; @endphp
                    @endif
                    <tr>
                        <td colspan='17' align='left'><u><b>{{ $xArName }}</b></u></td>
                    </tr>
                @endif

                @if ($disctr > 0)
                    @if ($tempcontYear != $xcontYear && $tempcontYear != '' && $rowcounter != 0)
                        @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-page-cut', [
                            'header' => $header,
                        ])
                        @php $rowcounter = 0 @endphp
                    @endif

                    <tr>
                        <td colspan="17">
                            <b>CONTRACT YEAR: {{ $xcontYear }} | DEVELOPMENT COST:
                                {{ number_format($xDevCost, 2) }}
                            </b>
                        </td>
                    </tr>
                @endif

                @if (!empty($myarray[$xdisarr]))
                    @foreach ($myarray[$xdisarr] as $rowcontract)
                        @php
                            $ctr++;
                            $xContNumber = trim(substr($rowcontract['ContNumber'], 4, 8));
                            $xContDate = $rowcontract['ContDate'];
                            $xBegBal = $rowcontract['BegBal'] ? $rowcontract['BegBal'] : 0;
                            $xCaBegBal = $rowcontract['CaBegBal'] ? $rowcontract['CaBegBal'] : 0;
                            $xReBegBal = $rowcontract['ReBegBal'] ? $rowcontract['ReBegBal'] : 0;
                            $xTrBegBal = $rowcontract['TrBegBal'] ? $rowcontract['TrBegBal'] : 0;
                            $xUpBegBal = $rowcontract['UpBegBal'] ? $rowcontract['UpBegBal'] : 0;
                            $xDwBegBal = $rowcontract['DwBegBal'] ? $rowcontract['DwBegBal'] : 0;
                            $xSJ = $rowcontract['SJ'] ? $rowcontract['SJ'] : 0;
                            $xCrjCs = $rowcontract['CrjCs'] ? $rowcontract['CrjCs'] : 0;
                            $xCrjFp = $rowcontract['CrjFp'] ? $rowcontract['CrjFp'] : 0;
                            $xCrjDp = $rowcontract['CrjDp'] ? $rowcontract['CrjDp'] : 0;
                            $xCrjInst = $rowcontract['CrjInst'] ? $rowcontract['CrjInst'] : 0;
                            $xAdjEntry = $rowcontract['AdjEntry'] ? $rowcontract['AdjEntry'] : 0;
                            $xCaBalAmt = $rowcontract['CaBalAmt'] ? $rowcontract['CaBalAmt'] : 0;
                            $xEndBal = $rowcontract['EndBal'] ? $rowcontract['EndBal'] : 0;
                            $xContStatus = $rowcontract['ContStatus'];
                            $rowcounter += $xContStatus ? 2 : 1;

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
                        @endphp

                        <tr>
                            <td width=21mm align='center'>{{ $xContNumber }}</td>
                            <td width=21mm align='center'>{{ $xContDate }}</td>
                            <td width=16mm align='right'>{{ $xBegBal ? number_format($xBegBal, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xCaBegBal ? number_format($xCaBegBal, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xReBegBal ? number_format($xReBegBal, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xTrBegBal ? number_format($xTrBegBal, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xUpBegBal ? number_format($xUpBegBal, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xDwBegBal ? number_format($xDwBegBal, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xSJ ? number_format($xSJ, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xCrjCs ? number_format($xCrjCs, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xCrjFp ? number_format($xCrjFp, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xCrjDp ? number_format($xCrjDp, 2) : '-' }}</td>
                            <td width=16mm align='right'>{{ $xCrjInst ? number_format($xCrjInst, 2) : '-' }}</td>
                            <td width=21mm align='right'>{{ $xAdjEntry ? number_format($xAdjEntry, 2) : '-' }}</td>
                            <td width=21mm align='right'>{{ $xCaBalAmt ? number_format($xCaBalAmt, 2) : '-' }}</td>
                            <td width=21mm align='right'>{{ $xEndBal ? number_format($xEndBal, 2) : '-' }}</td>
                            <td width=21mm align='left'>{{ $xContStatus }}</td>
                        </tr>

                        @if ($ctr >= $disctr)
                            <tr>
                                <td colspan='2'></td>
                                <td colspan='15'>
                                    <hr />
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b> SUB TOTAL ({{ $xcontYear }})</b>
                                </td>
                                <td width="16mm" align='right'>
                                    {{ $sub_BegBal ? number_format($sub_BegBal, 2) : '-' }}
                                </td>
                                <td width="16mm" align='right'>
                                    {{ $sub_CaBegBal ? number_format($sub_CaBegBal, 2) : '-' }}</td>
                                <td width="16mm" align='right'>
                                    {{ $sub_ReBegBal ? number_format($sub_ReBegBal, 2) : '-' }}</td>
                                <td width="16mm" align='right'>
                                    {{ $sub_TrBegBal ? number_format($sub_TrBegBal, 2) : '-' }}</td>
                                <td width="16mm" align='right'>
                                    {{ $sub_UpBegBal ? number_format($sub_UpBegBal, 2) : '-' }}</td>
                                <td width="16mm" align='right'>
                                    {{ $sub_DwBegBal ? number_format($sub_DwBegBal, 2) : '-' }}</td>
                                <td width="16mm" align='right'>
                                    {{ $sub_SJ ? number_format($sub_SJ, 2) : '-' }}
                                </td>
                                <td width="16mm" align='right'>
                                    {{ $sub_CrjCs ? number_format($sub_CrjCs, 2) : '-' }}
                                </td>
                                <td width="16mm" align='right'>
                                    {{ $sub_CrjFp ? number_format($sub_CrjFp, 2) : '-' }}
                                </td>
                                <td width="16mm" align='right'>
                                    {{ $sub_CrjDp ? number_format($sub_CrjDp, 2) : '-' }}
                                </td>
                                <td width="16mm" align='right'>
                                    {{ $sub_CrjInst ? number_format($sub_CrjInst, 2) : '-' }}</td>
                                <td width="21mm" align='right'>
                                    {{ $sub_AdjEntry ? number_format($sub_AdjEntry, 2) : '-' }}</td>
                                <td width="21mm" align='right'>
                                    {{ $sub_CaBalAmt ? number_format($sub_CaBalAmt, 2) : '-' }}</td>
                                <td width="21mm" align='right'>
                                    {{ $sub_EndBal ? number_format($sub_EndBal, 2) : '-' }}
                                </td>
                                <td width="21mm" align='left'>&nbsp;</td>
                            </tr>

                            @php
                                $sub_BegBal = $sub_CaBegBal = $sub_ReBegBal = $sub_TrBegBal = $sub_UpBegBal = $sub_DwBegBal = $sub_SJ = $sub_CrjCs = $sub_CrjFp = $sub_CrjDp = $sub_CrjInst = $sub_AdjEntry = $sub_CaBalAmt = $sub_EndBal = 0;
                                $rowcounter += 3;
                            @endphp
                        @endif

                        @if ($rowcounter >= 28 && $rowcounter != 0)
                            @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-page-cut', [
                                'header' => $header,
                            ])
                            @php $rowcounter = 0 @endphp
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

            @if ($rowcounter >= 24 && $rowcounter != 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.expn-header-page-cut', [
                    'header' => $header,
                ])
                @php $rowcounter = 0 @endphp
            @endif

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
                <td colspan="2"><b>GROUP AREA TOTAL</b></td>
                <td width="16mm" align='right'>{{ $t_BegBal ? number_format($t_BegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CaBegBal ? number_format($t_CaBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_ReBegBal ? number_format($t_ReBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_TrBegBal ? number_format($t_TrBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_UpBegBal ? number_format($t_UpBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_DwBegBal ? number_format($t_DwBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_SJ ? number_format($t_SJ, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjCs ? number_format($t_CrjCs, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjFp ? number_format($t_CrjFp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjDp ? number_format($t_CrjDp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $t_CrjInst ? number_format($t_CrjInst, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $t_AdjEntry ? number_format($t_AdjEntry, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $t_CaBalAmt ? number_format($t_CaBalAmt, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $t_EndBal ? number_format($t_EndBal, 2) : '-' }}</td>
                <td width="21mm" align='left'>&nbsp;</td>
            </tr>

            <tr>
                <td colspan='2'></td>
                <td colspan='15'>
                    <hr />
                </td>
            </tr>

            <tr>
                <td width="21mm"><b>GRAND TOTAL</b></td>
                <td width="21mm"><b></b></td>
                <td width="16mm" align='right'>{{ $g_BegBal ? number_format($g_BegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CaBegBal ? number_format($g_CaBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_ReBegBal ? number_format($g_ReBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_TrBegBal ? number_format($g_TrBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_UpBegBal ? number_format($g_UpBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_DwBegBal ? number_format($g_DwBegBal, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_SJ ? number_format($g_SJ, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjCs ? number_format($g_CrjCs, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjFp ? number_format($g_CrjFp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjDp ? number_format($g_CrjDp, 2) : '-' }}</td>
                <td width="16mm" align='right'>{{ $g_CrjInst ? number_format($g_CrjInst, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $g_AdjEntry ? number_format($g_AdjEntry, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $g_CaBalAmt ? number_format($g_CaBalAmt, 2) : '-' }}</td>
                <td width="21mm" align='right'>{{ $g_EndBal ? number_format($g_EndBal, 2) : '-' }}</td>
                <td width="21mm" align='left'>&nbsp;</td>
            </tr>
            <tr>
                <td colspan="2"></td>
                <td colspan="15">
                    <hr />
                </td>
            </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_details' => $footer_details])
    </page>
</body>

</html>
