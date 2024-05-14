<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>STATEMENT OF INCOME</title>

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
                <b>STATEMENT OF INCOME {{ '-' . $draft }}</b>
            </div>
            <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
                For the Period Ended
                {{ date('F j, Y', strtotime($header->date_from)) }} To {{ date('F j, Y', strtotime($header->date_to)) }}
            </div>

            <div style='position:absolute; width:100mm; height:5mm; right:0mm; top:7mm; font-size:12px;'>
                (With comparative figures for {{ date('F j, Y', strtotime($header->previousactual)) }})
            </div>

            <div style='position:absolute; width:20mm; height:6mm; left:4mm; top:0mm;'>
                <img src="eg_icon.png" width=70 height=70 />
            </div>

            <div
                style='position:absolute; width:50mm; height:7mm; right:0mm; top:12mm; font-size:16px; color:red; text-align:right;'>
                {{ $header->draft }}
            </div>

        </header>

        @php

            // initialize
            $tempArName = '';
            $tArea_lot_BegBal = $tArea_lot_CaBegBal = $tArea_lot_ReBegBal = $tArea_lot_TrBegBal = $tArea_lot_UpBegBal = $tArea_lot_DwBegBal = $tArea_lot_SJ = $tArea_lot_CrjCs = $tArea_lot_CrjFp = $tArea_lot_CrjDp = $tArea_lot_CrjInst = $tArea_lot_AdjEntry = $tArea_lot_CaBalAmt = $tArea_lot_EndBal = 0;
            $tArea_plan_BegBal = $tArea_plan_CaBegBal = $tArea_plan_ReBegBal = $tArea_plan_TrBegBal = $tArea_plan_UpBegBal = $tArea_plan_DwBegBal = $tArea_plan_SJ = $tArea_plan_CrjCs = $tArea_plan_CrjFp = $tArea_plan_CrjDp = $tArea_plan_CrjInst = $tArea_plan_AdjEntry = $tArea_plan_CaBalAmt = $tArea_plan_EndBal = 0;
            $tArea_epi_BegBal = $tArea_epi_CaBegBal = $tArea_epi_ReBegBal = $tArea_epi_TrBegBal = $tArea_epi_UpBegBal = $tArea_epi_DwBegBal = $tArea_epi_SJ = $tArea_epi_CrjCs = $tArea_epi_CrjFp = $tArea_epi_CrjDp = $tArea_epi_CrjInst = $tArea_epi_AdjEntry = $tArea_epi_CaBalAmt = $tArea_epi_EndBal = 0;
            $gArea_BegBal = $gArea_CaBegBal = $gArea_ReBegBal = $gArea_TrBegBal = $gArea_UpBegBal = $gArea_DwBegBal = $gArea_SJ = $gArea_CrjCs = $gArea_CrjFp = $gArea_CrjDp = $gArea_CrjInst = $gArea_AdjEntry = $gArea_CaBalAmt = $gArea_EndBal = 0;
        @endphp

        <table style="font-size:10px; position:relative; width:328mm; height:7mm; left:0mm; top:10mm;">
            <tr>
                <th width='280' height='6' rowspan='3' style='text-center' bgcolor='#C0C0C0'>
                    PARTICULARS</th>
                <th height='6' colspan='4' style='text-center' bgcolor='#C0C0C0'>THIS MONTH</th>
                <th height='6' colspan='4' style='text-center' bgcolor='#C0C0C0'>YEAR TO DATE</th>
                <th height='6' colspan='2' style='text-center' bgcolor='#C0C0C0'>$previousyear ACTUAL
                </th>
            </tr>
            <tr>
                <th width='95' height='6' rowspan='2' style='text-center' bgcolor='#C0C0C0'>BUDGET
                </th>
                <th width='95' height='6' rowspan='2' style='text-center' bgcolor='#C0C0C0'>ACTUAL
                </th>
                <th height='6' colspan='2' style='text-center' bgcolor='#C0C0C0'>VARIANCE</th>
                <th width='95' height='6' rowspan='2' style='text-center' bgcolor='#C0C0C0'>BUDGET
                </th>
                <th width='95' height='6' rowspan='2' style='text-center' bgcolor='#C0C0C0'>ACTUAL
                </th>
                <th height='6' colspan='2' style='text-center' bgcolor='#C0C0C0'>VARIANCE</th>
                <th width='95' height='6' rowspan='2' style='text-center' bgcolor='#C0C0C0'>THIS
                    MONTH</th>
                <th width='97' height='6' rowspan='2' style='text-center' bgcolor='#C0C0C0'>AS OF
                    $currentmonth</th>
            </tr>
            <tr>
                <th width='95' height='6' style='text-center' bgcolor='#C0C0C0'>AMOUNT</th>
                <th width='95' height='6' style='text-center' bgcolor='#C0C0C0'>PERCENTAGE</th>
                <th width='95' height='6' style='text-center' bgcolor='#C0C0C0'>AMOUNT</th>
                <th width='95' height='6' style='text-center' bgcolor='#C0C0C0'>PERCENTAGE</th>
            </tr>
            <tr>
                <td colspan='16'>&nbsp;</td>
            </tr>

            @foreach ($disarrayA as $row1)
                @php
                    $acctname = $row1['acctname'];
                    $bg_amount = $row1['bg_amount'];
                    $gl_amount = $row1['gl_amount'];
                    $variance = $row1['variance'];
                    $percentage = $row1['percentage'];
                    $bg_amount2 = $row1['bg_amount2'];
                    $gl_amount2 = $row1['gl_amount2'];
                    $variance2 = $row1['variance2'];
                    $percentage2 = $row1['percentage2'];
                    $gl_amount3 = $row1['gl_amount3'];
                    $gl_amount4 = $row1['gl_amount4'];

                    $subbg_amount1 += $bg_amount;
                    $subgl_amount1 += $gl_amount;

                    $subbg_amount1a += $bg_amount2;
                    $subgl_amount1a += $gl_amount2;

                    $subgl_amount1b += $gl_amount3;
                    $subgl_amount1c += $gl_amount4;
                @endphp

                <tr>
                    <td width=10>&nbsp;</td>
                    <td width=258 align='left'>{{ $acctname }}</td>
                    <td width=94 align='right'>{{ number_format($bg_amount, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($variance, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($percentage, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($bg_amount2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($variance2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($percentage2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount3, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount4, 2) }}</td>
                </tr>
            @endforeach

            @php
                $subvariance1 = floatval($subgl_amount1 - $subbg_amount1);
                $subpercentage1 = floatval(($subvariance1 / $subbg_amount1) * 100);
            @endphp

            @if (is_nan(floatval(($subvariance1 / $subbg_amount1) * 100)) ||
                    is_infinite(floatval(($subvariance1 / $subbg_amount1) * 100)))
                @php
                    $subpercentage1 = 0;
                @endphp
            @endif

            @php
                $subvariance1a = floatval($subgl_amount1a - $subbg_amount1a);
                $subpercentage1a = floatval(($subvariance1a / $subbg_amount1a) * 100);
            @endphp

            @if (is_nan(floatval(($subvariance1a / $subbg_amount1a) * 100)) ||
                    is_infinite(floatval(($subvariance1a / $subbg_amount1a) * 100)))
                @php
                    $subpercentage1a = 0;
                @endphp
            @endif

            <tr>
                <td colspan=2></td>
                <td>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan=2 align='right'>Total Revenue</td>
                <td align='right'>{{ number_format($subbg_amount1, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount1, 2) }}</td>
                <td align='right'>{{ number_format($subvariance1, 2) }}</td>
                <td align='right'>{{ number_format($subpercentage1, 2) }}</td>
                <td align='right'>{{ number_format($subbg_amount1a, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount1a, 2) }}</td>
                <td align='right'>{{ number_format($subvariance1a, 2) }}</td>
                <td align='right'>{{ number_format($subpercentage1a, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount1b, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount1c, 2) }}</td>
            </tr>
        </table>

        {{-- disarrayB --}}

        @php
            $subbg_amount2 = $subgl_amount2 = $subbg_amount2a = $subgl_amount2a = $subgl_amount2b = $subgl_amount2c = 0;
        @endphp
        @if (count($disarrayB) > 0)
            <table style='font-size:11px;'>
                <tr>
                    <td colspan=12>{{ str_repeat('.', 415) }}</td>
                </tr>
                <tr>
                    <td colspan=12 align='left'><b>LESS: DIRECT COSTS</b></td>
                </tr>
                @foreach ($disarrayB as $row2)
                    @php
                        $acctname = $row2['acctname'];
                        $bg_amount = $row2['bg_amount'];
                        $gl_amount = $row2['gl_amount'];
                        $variance = $row2['variance'];
                        $percentage = $row2['percentage'];
                        $bg_amount2 = $row2['bg_amount2'];
                        $gl_amount2 = $row2['gl_amount2'];
                        $variance2 = $row2['variance2'];
                        $percentage2 = $row2['percentage2'];
                        $gl_amount3 = $row2['gl_amount3'];
                        $gl_amount4 = $row2['gl_amount4'];

                        $subbg_amount2 += $bg_amount;
                        $subgl_amount2 += $gl_amount;

                        $subbg_amount2a += $bg_amount2;
                        $subgl_amount2a += $gl_amount2;

                        $subgl_amount2b += $gl_amount3;
                        $subgl_amount2c += $gl_amount4;
                    @endphp

                    <tr>
                        <td width=10>&nbsp;</td>
                        <td width=258 align='left'>{{ $acctname }}</td>
                        <td width=94 align='right'>{{ number_format($bg_amount, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($gl_amount, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($variance, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($percentage, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($bg_amount2, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($gl_amount2, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($variance2, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($percentage2, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($gl_amount3, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($gl_amount4, 2) }}</td>
                    </tr>
                @endforeach

                @php
                    $subvariance2 = floatval($subbg_amount2 - $subgl_amount2);
                    $subpercentage2 = floatval(($subvariance2 / $subbg_amount2) * 100);
                @endphp
                @if (is_nan(floatval(($subvariance2 / $subbg_amount2) * 100)) ||
                        is_infinite(floatval(($subvariance2 / $subbg_amount2) * 100)))
                    @php
                        $subpercentage2 = 0;
                    @endphp
                @endif

                @php
                    $subvariance2a = floatval($subbg_amount2a - $subgl_amount2a);
                    $subpercentage2a = floatval(($subvariance2a / $subbg_amount2a) * 100);
                @endphp
                @if (is_nan(floatval(($subvariance2a / $subbg_amount2a) * 100)) ||
                        is_infinite(floatval(($subvariance2a / $subbg_amount2a) * 100)))
                    @php
                        $subpercentage2a = 0;
                    @endphp
                @endif

                <tr>
                    <td colspan=2></td>
                    <td>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td colspan=2 align='right'>Total Direct Cost</td>
                    <td align='right'>{{ number_format($subbg_amount2, 2) }}</td>
                    <td align='right'>{{ number_format($subgl_amount2, 2) }}</td>
                    <td align='right'>{{ number_format($subvariance2, 2) }}</td>
                    <td align='right'>{{ number_format($subpercentage2, 2) }}</td>
                    <td align='right'>{{ number_format($subbg_amount2a, 2) }}</td>
                    <td align='right'>{{ number_format($subgl_amount2a, 2) }}</td>
                    <td align='right'>{{ number_format($subvariance2a, 2) }}</td>
                    <td align='right'>{{ number_format($subpercentage2a, 2) }}</td>
                    <td align='right'>{{ number_format($subgl_amount2b, 2) }}</td>
                    <td align='right'>{{ number_format($subgl_amount2c, 2) }}</td>
                </tr>

                @php
                    $grossincome1 = floatval($subbg_amount1 - $subbg_amount2);
                    $grossincome2 = floatval($subgl_amount1 - $subgl_amount2);
                    $grossincome3 = floatval($grossincome2 - $grossincome1);
                    $grossincome4 = floatval(($grossincome3 / $grossincome1) * 100);

                    $grossincome1a = floatval($subbg_amount1a - $subbg_amount2a);
                    $grossincome2a = floatval($subgl_amount1a - $subgl_amount2a);
                    $grossincome3a = floatval($grossincome2a - $grossincome1a);
                    $grossincome4a = floatval(($grossincome3a / $grossincome1a) * 100);

                    $grossincome1b = floatval($subgl_amount1b - $subgl_amount2b);
                    $grossincome1c = floatval($subgl_amount1c - $subgl_amount2c);
                @endphp

                {{-- <tr>
                    <td colspan=5>&nbsp;</td>
                </tr>
                <tr>
                    <td colspan=2 align='left'><b>GROSS INCOME</b></td>
                    <td align='right'>{{ number_format($grossincome1, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome2, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome3, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome4, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome1a, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome2a, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome3a, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome4a, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome1b, 2) }}</td>
                    <td align='right'>{{ number_format($grossincome1c, 2) }}</td>
                </tr>
            </table> --}}
            @else
                @php
                    $subvariance2 = floatval($subbg_amount2 - $subgl_amount2);
                    $subpercentage2 = floatval(($subvariance2 / $subbg_amount2) * 100);
                @endphp
                @if (is_nan(floatval(($subvariance2 / $subbg_amount2) * 100)) ||
                        is_infinite(floatval(($subvariance2 / $subbg_amount2) * 100)))
                    @php
                        $subpercentage2 = 0;
                    @endphp
                @endif

                @php
                    $subvariance2a = floatval($subbg_amount2a - $subgl_amount2a);
                    $subpercentage2a = floatval(($subvariance2a / $subbg_amount2a) * 100);
                @endphp
                @if (is_nan(floatval(($subvariance2a / $subbg_amount2a) * 100)) ||
                        is_infinite(floatval(($subvariance2a / $subbg_amount2a) * 100)))
                    @php
                        $subpercentage2a = 0;
                    @endphp
                @endif

                @php
                    $grossincome1 = floatval($subbg_amount1 - $subbg_amount2);
                    $grossincome2 = floatval($subgl_amount1 - $subgl_amount2);
                    $grossincome3 = floatval($grossincome2 - $grossincome1);
                    $grossincome4 = floatval(($grossincome3 / $grossincome1) * 100);

                    $grossincome1a = floatval($subbg_amount1a - $subbg_amount2a);
                    $grossincome2a = floatval($subgl_amount1a - $subgl_amount2a);
                    $grossincome3a = floatval($grossincome2a - $grossincome1a);
                    $grossincome4a = floatval(($grossincome3a / $grossincome1a) * 100);

                    $grossincome1b = floatval($subgl_amount1b - $subgl_amount2b);
                    $grossincome1c = floatval($subgl_amount1c - $subgl_amount2c);
                @endphp
        @endif

        @php
            $subbg_amount3 = $subgl_amount3 = $subbg_amount3a = $subgl_amount3a = $subgl_amount3b = $subgl_amount3c = 0;
        @endphp

        <table style='font-size:11px;'>
            <tr>
                <td colspan=12> {{ str_repeat('.', 415) }}</td>
            </tr>
            <tr>
                <td colspan=12 align='left'><b>LESS: OPERATING EXPENSES</b></td>
            </tr>


            @foreach ($disarrayC as $row3)
                @php
                    $acctname = $row3['acctname'];
                    $bg_amount = $row3['bg_amount'];
                    $gl_amount = $row3['gl_amount'];
                    $variance = $row3['variance'];
                    $percentage = $row3['percentage'];
                    $bg_amount2 = $row3['bg_amount2'];
                    $gl_amount2 = $row3['gl_amount2'];
                    $variance2 = $row3['variance2'];
                    $percentage2 = $row3['percentage2'];
                    $gl_amount3 = $row3['gl_amount3'];
                    $gl_amount4 = $row3['gl_amount4'];

                    $subbg_amount3 += $bg_amount;
                    $subgl_amount3 += $gl_amount;

                    $subbg_amount3a += $bg_amount2;
                    $subgl_amount3a += $gl_amount2;

                    $subgl_amount3b += $gl_amount3;
                    $subgl_amount3c += $gl_amount4;
                @endphp

                <tr>
                    <td width=10>&nbsp;</td>
                    <td width=258 align='left'>{{ $acctname }}</td>
                    <td width=94 align='right'>{{ number_format($bg_amount, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($variance, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($percentage, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($bg_amount2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($variance2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($percentage2, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount3, 2) }}</td>
                    <td width=94 align='right'>{{ number_format($gl_amount4, 2) }}</td>
                </tr>
            @endforeach

            @php
                $subvariance3 = floatval($subbg_amount3 - $subgl_amount3);
                $subpercentage3 = floatval(($subvariance3 / $subbg_amount3) * 100);
            @endphp

            @if (is_nan(floatval(($subvariance3 / $subbg_amount3) * 100)) ||
                    is_infinite(floatval(($subvariance3a / $subbg_amount3a) * 100)))
                @php
                    $subpercentage3a = 0;
                @endphp
            @endif

            @php
                $subvariance3a = floatval($subbg_amount3a - $subgl_amount3a);
                $subpercentage3a = floatval(($subvariance3a / $subbg_amount3a) * 100);
            @endphp
            @if (is_nan(floatval(($subvariance3a / $subbg_amount3a) * 100)) ||
                    is_infinite(floatval(($subvariance3a / $subbg_amount3a) * 100)))
                @php
                    $subpercentage3a = 0;
                @endphp
            @endif

            <tr>
                <td colspan=2></td>
                <td>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan=2 align='right'>Total Operating Expenses</td>
                <td align='right'>{{ number_format($subbg_amount3, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount3, 2) }}</td>
                <td align='right'>{{ number_format($subvariance3, 2) }}</td>
                <td align='right'>{{ number_format($subpercentage3, 2) }}</td>
                <td align='right'>{{ number_format($subbg_amount3a, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount3a, 2) }}</td>
                <td align='right'>{{ number_format($subvariance3a, 2) }}</td>
                <td align='right'>{{ number_format($subpercentage3a, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount3b, 2) }}</td>
                <td align='right'>{{ number_format($subgl_amount3c, 2) }}</td>
            </tr>

            <tr>
                <td colspan=5>&nbsp;</td>
            </tr>

            @php
                $netfrmop_expense1 = floatval($grossincome1 - $subbg_amount3);
                $netfrmop_expense2 = floatval($grossincome2 - $subgl_amount3);
                $netfrmop_expense3 = floatval($netfrmop_expense2 - $netfrmop_expense1);
                $netfrmop_expense4 = floatval(($netfrmop_expense3 / $netfrmop_expense1) * 100);

                $netfrmop_expense1a = floatval($grossincome1a - $subbg_amount3a);
                $netfrmop_expense2a = floatval($grossincome2a - $subgl_amount3a);
                $netfrmop_expense3a = floatval($netfrmop_expense2a - $netfrmop_expense1a);
                $netfrmop_expense4a = floatval(($netfrmop_expense3a / $netfrmop_expense1a) * 100);

                $netfrmop_expense1b = floatval($grossincome1b - $subgl_amount3b);
                $netfrmop_expense1c = floatval($grossincome1c - $subgl_amount3c);
            @endphp

            {{-- <tr>
                <td colspan=2 align='left'><b>NET INCOME FROM OPERATIONS</b></td>
                <td align='right'>{{ number_format($netfrmop_expense1, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense2, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense3, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense4, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense1a, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense2a, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense3a, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense4a, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense1b, 2) }}</td>
                <td align='right'>{{ number_format($netfrmop_expense1c, 2) }}</td>
            </tr>
        </table> --}}

            <table style='font-size:11px;'>
                <tr>
                    <td colspan=12>{{ str_repeat('.', 415) }}</td>
                </tr>

                @php
                    $subbg_amount4 = $subgl_amount4 = $subbg_amount4a = $subgl_amount4a = $subgl_amount4b = $subgl_amount4c = 0;
                @endphp

                @if (count($disarrayD) > 0)
                    <tr>
                        <td colspan=12 align='left'><b>LESS: OTHER EXPENSES</b></td>
                    </tr>

                    @foreach ($disarrayD as $row4)
                        @php
                            $acctname = $row4['acctname'];
                            $bg_amount = $row4['bg_amount'];
                            $gl_amount = $row4['gl_amount'];
                            $variance = $row4['variance'];
                            $percentage = $row4['percentage'];
                            $bg_amount2 = $row4['bg_amount2'];
                            $gl_amount2 = $row4['gl_amount2'];
                            $variance2 = $row4['variance2'];
                            $percentage2 = $row4['percentage2'];
                            $gl_amount3 = $row4['gl_amount3'];
                            $gl_amount4 = $row4['gl_amount4'];

                            $subbg_amount4 += $bg_amount;
                            $subgl_amount4 += $gl_amount;

                            $subbg_amount4a += $bg_amount2;
                            $subgl_amount4a += $gl_amount2;

                            $subgl_amount4b += $gl_amount3;
                            $subgl_amount4c += $gl_amount4;
                        @endphp

                        <tr>
                            <td width=10>&nbsp;</td>
                            <td width=258 align='left'>{{ $acctname }}</td>
                            <td width=94 align='right'>{{ number_format($bg_amount, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($gl_amount, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($variance, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($percentage, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($bg_amount2, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($gl_amount2, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($variance2, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($percentage2, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($gl_amount3, 2) }}</td>
                            <td width=94 align='right'>{{ number_format($gl_amount4, 2) }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td width=10>&nbsp;</td>
                        <td width=258 align='left'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                        <td width=94 align='right'>&nbsp;</td>
                    </tr>
                @endif

                @php
                    $subvariance4 = floatval($subbg_amount4 - $subgl_amount4);
                    $subpercentage4 = floatval(($subvariance4 / $subbg_amount4) * 100);
                @endphp
                @if (is_nan(floatval(($subvariance4 / $subbg_amount4) * 100)) ||
                        is_infinite(floatval(($subvariance4 / $subbg_amount4) * 100)))
                    @php
                        $subpercentage4 = 0;
                    @endphp
                @endif

                @php
                    $subvariance4a = floatval($subbg_amount4a - $subgl_amount4a);
                    $subpercentage4a = floatval(($subvariance4a / $subbg_amount4a) * 100);
                @endphp
                @if (is_nan(floatval(($subvariance4a / $subbg_amount4a) * 100)) ||
                        is_infinite(floatval(($subvariance4a / $subbg_amount4a) * 100)))
                    @php
                        $subpercentage4a = 0;
                    @endphp
                @endif

                @if (count($disarrayD) > 0)
                    <tr>
                        <td colspan=2></td>
                        <td>
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan=2 align='right'>Total Other Expenses</td>
                        <td align='right'>{{ number_format($subbg_amount4, 2) }}</td>
                        <td align='right'>{{ number_format($subgl_amount4, 2) }}</td>
                        <td align='right'>{{ number_format($subvariance4, 2) }}</td>
                        <td align='right'>{{ number_format($subpercentage4, 2) }}</td>
                        <td align='right'>{{ number_format($subbg_amount4a, 2) }}</td>
                        <td align='right'>{{ number_format($subgl_amount4a, 2) }}</td>
                        <td align='right'>{{ number_format($subvariance4a, 2) }}</td>
                        <td align='right'>{{ number_format($subpercentage4a, 2) }}</td>
                        <td align='right'>{{ number_format($subgl_amount4b, 2) }}</td>
                        <td align='right'>{{ number_format($subgl_amount4c, 2) }}</td>
                    </tr>
                @endif

                @php
                    $netbeftax1 = floatval($netfrmop_expense1 - $subbg_amount4);
                    $netbeftax2 = floatval($netfrmop_expense2 - $subgl_amount4);
                    $netbeftax3 = floatval($netbeftax2 - $netbeftax1);
                    $netbeftax4 = floatval(($netbeftax3 / $netbeftax1) * 100);
                @endphp

                @if (is_nan(floatval(($netbeftax3 / $netbeftax1) * 100)) || is_infinite(floatval(($netbeftax3 / $netbeftax1) * 100)))
                    @php
                        $netbeftax4 = 0;
                    @endphp
                @endif

                @php
                    $netbeftax1b = floatval($netfrmop_expense1b - $subgl_amount4b);
                    $netbeftax1c = floatval($netfrmop_expense1c - $subgl_amount4c);
                @endphp

                <tr>
                    <td colspan=5>&nbsp;</td>
                </tr>
                <tr>
                    <td colspan=2 align='left'><b>NET INCOME BEFORE TAX</b></td>
                    <td align='right'>{{ number_format($netbeftax1, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax2, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax3, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax4, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax1a, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax2a, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax3a, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax4a, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax1b, 2) }}</td>
                    <td align='right'>{{ number_format($netbeftax1c, 2) }}</td>
                </tr>
            </table>

            {{-- disarrayE --}}

            <table style='font-size:11px;'>
                <tr>
                    <td width=275 align='left'><b>LESS: PROVISION FOR INCOME TAX</b></td>
                    @foreach ($disarrayE as $row4)
                        @php
                            $subbg_amount5 = $row4['bg_amount'];
                            $subgl_amount5 = $row4['gl_amount'];
                            $subvariance5 = $row4['variance'];
                            $subpercentage5 = $row4['percentage'];
                            $subbg_amount5a = $row4['bg_amount2'];
                            $subgl_amount5a = $row4['gl_amount2'];
                            $subvariance5a = $row4['variance2'];
                            $subpercentage5a = $row4['percentage2'];
                            $subgl_amount5b = $row4['gl_amount3'];
                            $subgl_amount5c = $row4['gl_amount4'];

                            if ($subbg_amount5 == 0) {
                                $subbg_amount5 = '-';
                            }
                            if ($subgl_amount5 == 0) {
                                $subgl_amount5 = '-';
                            }
                            if ($subvariance5 == 0) {
                                $subvariance5 = '-';
                            }
                            if ($subpercentage5 == 0) {
                                $subpercentage5 = '-';
                            }

                            if ($subbg_amount5a == 0) {
                                $subbg_amount5a = '-';
                            }
                            if ($subgl_amount5a == 0) {
                                $subgl_amount5a = '-';
                            }
                            if ($subvariance5a == 0) {
                                $subvariance5a = '-';
                            }
                            if ($subpercentage5a == 0) {
                                $subpercentage5a = '-';
                            }

                            if ($subgl_amount5b == 0) {
                                $subgl_amount5b = '-';
                            }
                            if ($subgl_amount5c == 0) {
                                $subgl_amount5c = '-';
                            }
                        @endphp

                        <td width=94 align='right'>{{ number_format($subbg_amount5, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subgl_amount5, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subvariance5, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subpercentage5, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subbg_amount5a, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subgl_amount5a, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subvariance5a, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subpercentage5a, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subgl_amount5b, 2) }}</td>
                        <td width=94 align='right'>{{ number_format($subgl_amount5c, 2) }}</td>
                    @endforeach
                </tr>
            </table>

            @php
                $netaftertax1 = floatval($netbeftax1 - $subbg_amount5);
                $netaftertax2 = floatval($netbeftax2 - $subgl_amount5);
                $netaftertax3 = floatval($netbeftax3 + $subvariance5);
                $netaftertax4 = floatval(($netaftertax3 / $netaftertax1) * 100);
            @endphp
            @if (is_nan(floatval(($netaftertax3 / $netaftertax1) * 100)) ||
                    is_infinite(floatval(($netaftertax3 / $netaftertax1) * 100)))
                @php
                    $netaftertax4 = 0;
                @endphp
            @endif

            @php
                $netaftertax1a = floatval($netbeftax1a - $subbg_amount5a);
                $netaftertax2a = floatval($netbeftax2a - $subgl_amount5a);
                $netaftertax3a = floatval($netbeftax3a + $subvariance5a);
                $netaftertax4a = floatval(($netaftertax3a / $netaftertax1a) * 100);
            @endphp
            @if (is_nan(floatval(($netaftertax3a / $netaftertax1a) * 100)) ||
                    is_infinite(floatval(($netaftertax3a / $netaftertax1a) * 100)))
                @php
                    $netaftertax4a = 0;
                @endphp
            @endif

            <table style='font-size:11px;'>
                <tr>
                    <td width=275 align='left'><b>NET INCOME AFTER TAX</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax1, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax2, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax3, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax4, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax1a, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax2a, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax3a, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax4a, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax1b, 2) }}</b></td>
                    <td width=94 align='right'><b>{{ number_format($netaftertax1c, 2) }}</b></td>
                </tr>
                <tr>
                    <td width=275 align='left'>&nbsp;</td>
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






            <br />
            <div style="page-break-after: always; "></div>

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
