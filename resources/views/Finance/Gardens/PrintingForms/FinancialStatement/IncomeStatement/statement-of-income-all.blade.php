<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Statement Of Income</title>
    @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-css')

    <style>
        @page {
            margin: 5mm 8mm;
        }

        footer {
            position: fixed;
            bottom: -5mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer])

    @php
        $count = 0;
        $rowcount = 0;
        $subpercentage1 = $subpercentage1a = $subpercentage2 = $subpercentage2a = $subpercentage3 = $subpercentage3a = $subpercentage4 = $subpercentage4a = 0;
        $subbg_amount1 = $subgl_amount1 = $subbg_amount1a = $subgl_amount1a = $subgl_amount1b = $subgl_amount1c = 0;
        $subbg_amount2 = $subgl_amount2 = $subbg_amount2a = $subgl_amount2a = $subgl_amount2b = $subgl_amount2c = 0;
        $subbg_amount3 = $subgl_amount3 = $subbg_amount3a = $subgl_amount3a = $subgl_amount3b = $subgl_amount3c = 0;
        $subbg_amount4 = $subgl_amount4 = $subbg_amount4a = $subgl_amount4a = $subgl_amount4b = $subgl_amount4c = 0;
        $subbg_amount5 = $subgl_amount5 = $subbg_amount5a = $subgl_amount5a = $subgl_amount5b = $subgl_amount5c = $subvariance5 = $subvariance5a = 0;
    @endphp

    <table class="w-full border-separate" style='font-size:11px;'>
        @foreach ($disarrayA as $itemA)
            @if ($rowcount == 0)
                @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
            @endif
            @php
                if ($count == 0) {
                    echo '<tr><td colspan="12" class="font-bold">REVENUE</td></tr>';
                }
                $acctname = $itemA['acctname'];
                $bg_amount = $itemA['bg_amount'];
                $gl_amount = $itemA['gl_amount'];
                $variance = $itemA['variance'];
                $percentage = $itemA['percentage'];
                $bg_amount2 = $itemA['bg_amount2'];
                $gl_amount2 = $itemA['gl_amount2'];
                $variance2 = $itemA['variance2'];
                $percentage2 = $itemA['percentage2'];
                $gl_amount3 = $itemA['gl_amount3'];
                $gl_amount4 = $itemA['gl_amount4'];

                $subbg_amount1 += $bg_amount;
                $subgl_amount1 += $gl_amount;

                $subbg_amount1a += $bg_amount2;
                $subgl_amount1a += $gl_amount2;

                $subgl_amount1b += $gl_amount3;
                $subgl_amount1c += $gl_amount4;
                $count++;
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp

            <tr>
                <td width="10"></td>
                <td width="160" class="pl-sm">{{ $acctname }}</td>
                <td class="text-right" width="76">{{ number_format($bg_amount, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($gl_amount, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($variance, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($percentage, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($bg_amount2, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($gl_amount2, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($variance2, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($percentage2, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($gl_amount3, 2) }}</td>
                <td class="text-right" width="76">{{ number_format($gl_amount4, 2) }}</td>
            </tr>
        @endforeach
        @php
            $subvariance1 = floatval($subgl_amount1 - $subbg_amount1);
            $subpercentage1 = $subvariance1 == 0 ? 0 : floatval(($subvariance1 / $subbg_amount1) * 100);
            $subvariance1a = floatval($subgl_amount1a - $subbg_amount1a);
            $subpercentage1a = $subvariance1a == 0 ? 0 : floatval(($subvariance1a / $subbg_amount1a) * 100);
            $count++;
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="2"></td>
            <td colspan="10">
                <hr />
            </td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="2" class="text-right">Total Revenue</td>
            <td class="text-right">{{ number_format($subbg_amount1, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount1, 2) }}</td>
            <td class="text-right">{{ number_format($subvariance1, 2) }}</td>
            <td class="text-right">{{ number_format($subpercentage1, 2) }}</td>
            <td class="text-right">{{ number_format($subbg_amount1a, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount1a, 2) }}</td>
            <td class="text-right">{{ number_format($subvariance1a, 2) }}</td>
            <td class="text-right">{{ number_format($subpercentage1a, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount1b, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount1c, 2) }}</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp

        @if (count($disarrayB) > 0)
            <tr>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td colspan="12" class="font-bold border-top-dashed">LESS: DIRECT COSTS</td>
            </tr>
            @php
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp

            @foreach ($disarrayB as $itemB)
                @if ($rowcount == 0)
                    @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
                @endif
                @php
                    $acctname = $itemB['acctname'];
                    $bg_amount = $itemB['bg_amount'];
                    $gl_amount = $itemB['gl_amount'];
                    $variance = $itemB['variance'];
                    $percentage = $itemB['percentage'];
                    $bg_amount2 = $itemB['bg_amount2'];
                    $gl_amount2 = $itemB['gl_amount2'];
                    $variance2 = $itemB['variance2'];
                    $percentage2 = $itemB['percentage2'];
                    $gl_amount3 = $itemB['gl_amount3'];
                    $gl_amount4 = $itemB['gl_amount4'];

                    $subbg_amount2 += $bg_amount;
                    $subgl_amount2 += $gl_amount;

                    $subbg_amount2a += $bg_amount2;
                    $subgl_amount2a += $gl_amount2;

                    $subgl_amount2b += $gl_amount3;
                    $subgl_amount2c += $gl_amount4;
                    $count++;
                    $rowcount++;
                    if ($rowcount >= 40) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $rowcount = 0;
                    }
                @endphp

                <tr>
                    <td colspan="2">{{ $acctname }}</td>
                    <td class="text-right">{{ number_format($bg_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($variance, 2) }}</td>
                    <td class="text-right">{{ number_format($percentage, 2) }}</td>
                    <td class="text-right">{{ number_format($bg_amount2, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount2, 2) }}</td>
                    <td class="text-right">{{ number_format($variance2, 2) }}</td>
                    <td class="text-right">{{ number_format($percentage2, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount3, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount4, 2) }}</td>
                </tr>
            @endforeach

            @php
                $subvariance2 = floatval($subbg_amount2 - $subgl_amount2);
                $subpercentage2 = $subvariance2 == 0 ? 0 : floatval(($subvariance2 / $subbg_amount2) * 100);
                $subvariance2a = floatval($subbg_amount2a - $subgl_amount2a);
                $subpercentage2a = $subvariance2a == 0 ? 0 : floatval(($subvariance2a / $subbg_amount2a) * 100);
                $count++;
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp

            <tr>
                <td colspan="2"></td>
                <td colspan="10">
                    <hr />
                </td>
            </tr>
            @php
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp
            <tr>
                <td colspan="2" class="text-right">Total Direct Cost</td>
                <td class="text-right">{{ number_format($subbg_amount2, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount2, 2) }}</td>
                <td class="text-right">{{ number_format($subvariance2, 2) }}</td>
                <td class="text-right">{{ number_format($subpercentage2, 2) }}</td>
                <td class="text-right">{{ number_format($subbg_amount2a, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount2a, 2) }}</td>
                <td class="text-right">{{ number_format($subvariance2a, 2) }}</td>
                <td class="text-right">{{ number_format($subpercentage2a, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount2b, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount2c, 2) }}</td>
            </tr>
        @endif

        @php
            $subvariance2 = floatval($subgl_amount2 - $subbg_amount2);
            $subpercentage2 = $subvariance2 == 0 ? 0 : floatval(($subvariance2 / $subbg_amount2) * 100);
            $subvariance2a = floatval($subgl_amount2a - $subbg_amount2a);
            $subpercentage2a = $subvariance2a == 0 ? 0 : floatval(($subvariance2a / $subbg_amount2a) * 100);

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
            $count++;
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td>&nbsp;</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="12" class="font-bold border-top-dashed">LESS: OPERATING EXPENSES</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp

        @foreach ($disarrayC as $itemC)
            @if ($rowcount == 0)
                @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
            @endif
            @php
                $acctname = $itemC['acctname'];
                $bg_amount = $itemC['bg_amount'];
                $gl_amount = $itemC['gl_amount'];
                $variance = $itemC['variance'];
                $percentage = $itemC['percentage'];
                $bg_amount2 = $itemC['bg_amount2'];
                $gl_amount2 = $itemC['gl_amount2'];
                $variance2 = $itemC['variance2'];
                $percentage2 = $itemC['percentage2'];
                $gl_amount3 = $itemC['gl_amount3'];
                $gl_amount4 = $itemC['gl_amount4'];

                $subbg_amount3 += $bg_amount;
                $subgl_amount3 += $gl_amount;

                $subbg_amount3a += $bg_amount2;
                $subgl_amount3a += $gl_amount2;

                $subgl_amount3b += $gl_amount3;
                $subgl_amount3c += $gl_amount4;
                $count++;
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp

            <tr>
                <td colspan="2">{{ $acctname }}</td>
                <td class="text-right">{{ number_format($bg_amount, 2) }}</td>
                <td class="text-right">{{ number_format($gl_amount, 2) }}</td>
                <td class="text-right">{{ number_format($variance, 2) }}</td>
                <td class="text-right">{{ number_format($percentage, 2) }}</td>
                <td class="text-right">{{ number_format($bg_amount2, 2) }}</td>
                <td class="text-right">{{ number_format($gl_amount2, 2) }}</td>
                <td class="text-right">{{ number_format($variance2, 2) }}</td>
                <td class="text-right">{{ number_format($percentage2, 2) }}</td>
                <td class="text-right">{{ number_format($gl_amount3, 2) }}</td>
                <td class="text-right">{{ number_format($gl_amount4, 2) }}</td>
            </tr>
        @endforeach

        @php
            $subvariance3 = floatval($subbg_amount3 - $subgl_amount3);
            $subpercentage3 = $subvariance3 == 0 ? 0 : floatval(($subvariance3 / $subbg_amount3) * 100);
            $subvariance3a = floatval($subbg_amount3a - $subgl_amount3a);
            $subpercentage3a = $subvariance3a == 0 ? 0 : floatval(($subvariance3a / $subbg_amount3a) * 100);
            $count++;
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="2"></td>
            <td colspan="10">
                <hr />
            </td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="2" class="text-right">Total Operating Expenses</td>
            <td class="text-right">{{ number_format($subbg_amount3, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount3, 2) }}</td>
            <td class="text-right">{{ number_format($subvariance3, 2) }}</td>
            <td class="text-right">{{ number_format($subpercentage3, 2) }}</td>
            <td class="text-right">{{ number_format($subbg_amount3a, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount3a, 2) }}</td>
            <td class="text-right">{{ number_format($subvariance3a, 2) }}</td>
            <td class="text-right">{{ number_format($subpercentage3a, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount3b, 2) }}</td>
            <td class="text-right">{{ number_format($subgl_amount3c, 2) }}</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp

        <tr>
        <td colspan="12">&nbsp;</td>
            </tr>
    @php
        $rowcount++;
        if ($rowcount >= 40) {
            echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
            $rowcount = 0;
        }
    @endphp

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
            $count++;
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
    <tr>
    <td colspan="2" class="font-bold border-top-dashed">INCOME AFTER OPERATING EXPENSE</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense1, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense2, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense3, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense4, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense1a, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense2a, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense3a, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense4a, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense1b, 2) }}</td>
    <td class="text-right border-top-dashed">{{ number_format($netfrmop_expense1c, 2) }}</td>
    </tr>

    @php
    $subbg_amount5m = $subgl_amount5m = $subbg_amount5ma = $subgl_amount5ma = $subgl_amount5mb = $subgl_amount5mc = 0;
@endphp

@if (count($disarrayManagementFee) > 0)
    {{-- <tr>
        <td colspan="12">&nbsp;</td>
    </tr> --}}
    <tr>
        <td colspan="12" class="font-bold">LESS:</td>
    </tr>

    @foreach ($disarrayManagementFee as $itemM)
        @php
            $acctname = $itemM['acctname'];
            $bg_amount = $itemM['bg_amount'];
            $gl_amount = $itemM['gl_amount'];
            $variance = $itemM['variance'];
            $percentage = $itemM['percentage'];
            $bg_amount2 = $itemM['bg_amount2'];
            $gl_amount2 = $itemM['gl_amount2'];
            $variance2 = $itemM['variance2'];
            $percentage2 = $itemM['percentage2'];
            $gl_amount3 = $itemM['gl_amount3'];
            $gl_amount4 = $itemM['gl_amount4'];

            $subbg_amount5m += $bg_amount;
            $subgl_amount5m += $gl_amount;
            $subbg_amount5ma += $bg_amount2;
            $subgl_amount5ma += $gl_amount2;
            $subgl_amount5mb += $gl_amount3;
            $subgl_amount5mc += $gl_amount4;
        @endphp

        <tr>
            <td width="10"></td>
            <td width="160" class="pl-sm">{{ $acctname }}</td>
            <td class="text-right">{{ number_format($bg_amount, 2) }}</td>
            <td class="text-right">{{ number_format($gl_amount, 2) }}</td>
            <td class="text-right">{{ number_format($variance, 2) }}</td>
            <td class="text-right">{{ number_format($percentage, 2) }}</td>
            <td class="text-right">{{ number_format($bg_amount2, 2) }}</td>
            <td class="text-right">{{ number_format($gl_amount2, 2) }}</td>
            <td class="text-right">{{ number_format($variance2, 2) }}</td>
            <td class="text-right">{{ number_format($percentage2, 2) }}</td>
            <td class="text-right">{{ number_format($gl_amount3, 2) }}</td>
            <td class="text-right">{{ number_format($gl_amount4, 2) }}</td>
        </tr>
    @endforeach
@endif

        @if (count($disarrayD) > 0)
            <tr>
                <td colspan="12">&nbsp;</td>
            </tr>
            @php
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp
            <tr>
                <td colspan="12" class="font-bold border-top-dashed">LESS: OTHER EXPENSES</td>
            </tr>

            @foreach ($disarrayD as $itemD)
                @if ($rowcount == 0)
                    @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
                @endif
                @php
                    $acctname = $itemD['acctname'];
                    $bg_amount = $itemD['bg_amount'];
                    $gl_amount = $itemD['gl_amount'];
                    $variance = $itemD['variance'];
                    $percentage = $itemD['percentage'];
                    $bg_amount2 = $itemD['bg_amount2'];
                    $gl_amount2 = $itemD['gl_amount2'];
                    $variance2 = $itemD['variance2'];
                    $percentage2 = $itemD['percentage2'];
                    $gl_amount3 = $itemD['gl_amount3'];
                    $gl_amount4 = $itemD['gl_amount4'];

                    $subbg_amount4 += $bg_amount;
                    $subgl_amount4 += $gl_amount;

                    $subbg_amount4a += $bg_amount2;
                    $subgl_amount4a += $gl_amount2;

                    $subgl_amount4b += $gl_amount3;
                    $subgl_amount4c += $gl_amount4;
                    $count++;
                    $rowcount++;
                    if ($rowcount >= 40) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $rowcount = 0;
                    }
                @endphp

                <tr>
                    <td colspan="2">{{ $acctname }}</td>
                    <td class="text-right">{{ number_format($bg_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($variance, 2) }}</td>
                    <td class="text-right">{{ number_format($percentage, 2) }}</td>
                    <td class="text-right">{{ number_format($bg_amount2, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount2, 2) }}</td>
                    <td class="text-right">{{ number_format($variance2, 2) }}</td>
                    <td class="text-right">{{ number_format($percentage2, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount3, 2) }}</td>
                    <td class="text-right">{{ number_format($gl_amount4, 2) }}</td>
                </tr>
            @endforeach

            @php
                $subvariance4 = floatval($subbg_amount4 - $subgl_amount4);
                $subpercentage4 = $subvariance4 == 0 ? 0 : floatval(($subvariance4 / $subbg_amount4) * 100);
                $subvariance4a = floatval($subbg_amount4a - $subgl_amount4a);
                $subpercentage4a = $subvariance4a == 0 ? 0 : floatval(($subvariance4a / $subbg_amount4a) * 100);
                $count++;
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp

            <tr>
                <td colspan="2"></td>
                <td colspan="10">
                    <hr />
                </td>
            </tr>
            @php
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp
            <tr>
                <td colspan="2" class="text-right">Total Other Expenses</td>
                <td class="text-right">{{ number_format($subbg_amount4, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount4, 2) }}</td>
                <td class="text-right">{{ number_format($subvariance4, 2) }}</td>
                <td class="text-right">{{ number_format($subpercentage4, 2) }}</td>
                <td class="text-right">{{ number_format($subbg_amount4a, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount4a, 2) }}</td>
                <td class="text-right">{{ number_format($subvariance4a, 2) }}</td>
                <td class="text-right">{{ number_format($subpercentage4a, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount4b, 2) }}</td>
                <td class="text-right">{{ number_format($subgl_amount4c, 2) }}</td>
            </tr>
            @php
                $rowcount++;
                if ($rowcount >= 40) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp
        @endif

        @php
            $netbeftax1 = floatval($netfrmop_expense1 - $subbg_amount5m - $subbg_amount4);
            $netbeftax2 = floatval($netfrmop_expense2 - $subgl_amount5m - $subgl_amount4);
            $netbeftax3 = floatval($netbeftax2 - $netbeftax1);
            $netbeftax4 = $netbeftax3 == 0 ? 0 : floatval(($netbeftax3 / $netbeftax1) * 100);

            $netbeftax1a = floatval($netfrmop_expense1a - $subbg_amount5ma - $subbg_amount4a);
            $netbeftax2a = floatval($netfrmop_expense2a - $subgl_amount5ma - $subgl_amount4a);
            $netbeftax3a = floatval($netbeftax2a - $netbeftax1a);
            $netbeftax4a = $netbeftax3a == 0 ? 0 : floatval(($netbeftax3a / $netbeftax1a) * 100);

            $netbeftax1b = floatval($netfrmop_expense1b - $subgl_amount5mb - $subgl_amount4b);
            $netbeftax1c = floatval($netfrmop_expense1c - $subgl_amount5mc - $subgl_amount4c);
            $count++;
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp

        <tr>
            <td colspan="12">&nbsp;</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="2" class="font-bold">NET INCOME BEFORE TAX</td>
            <td class="text-right">{{ number_format($netbeftax1, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax2, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax3, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax4, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax1a, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax2a, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax3a, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax4a, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax1b, 2) }}</td>
            <td class="text-right">{{ number_format($netbeftax1c, 2) }}</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="12">&nbsp;</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="2" class="font-bold">LESS: PROVISION FOR INCOME TAX</td>
            @if (count($disarrayE) > 0)
                @foreach ($disarrayE as $itemE)
                    @if ($rowcount == 0)
                        @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
                    @endif
                    @php
                        $subbg_amount5 = $itemE['bg_amount'];
                        $subgl_amount5 = $itemE['gl_amount'];
                        $subvariance5 = $itemE['variance'];
                        $subpercentage5 = $itemE['percentage'];
                        $subbg_amount5a = $itemE['bg_amount2'];
                        $subgl_amount5a = $itemE['gl_amount2'];
                        $subvariance5a = $itemE['variance2'];
                        $subpercentage5a = $itemE['percentage2'];
                        $subgl_amount5b = $itemE['gl_amount3'];
                        $subgl_amount5c = $itemE['gl_amount4'];
                        $count++;
                        $rowcount++;
                        if ($rowcount >= 40) {
                            echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                            $rowcount = 0;
                        }
                    @endphp

                    <td class="text-right">{{ $subbg_amount5 == 0 ? '' : number_format($subbg_amount5, 2) }}</td>
                    <td class="text-right">{{ $subgl_amount5 == 0 ? '' : number_format($subgl_amount5, 2) }}</td>
                    <td class="text-right">{{ $subvariance5 == 0 ? '' : number_format($subvariance5, 2) }}</td>
                    <td class="text-right">{{ $subpercentage5 == 0 ? '' : number_format($subpercentage5, 2) }}</td>
                    <td class="text-right">{{ $subbg_amount5a == 0 ? '' : number_format($subbg_amount5a, 2) }}</td>
                    <td class="text-right">{{ $subgl_amount5a == 0 ? '' : number_format($subgl_amount5a, 2) }}</td>
                    <td class="text-right">{{ $subvariance5a == 0 ? '' : number_format($subvariance5a, 2) }}</td>
                    <td class="text-right">{{ $subpercentage5a == 0 ? '' : number_format($subpercentage5a, 2) }}</td>
                    <td class="text-right">{{ $subgl_amount5b == 0 ? '' : number_format($subgl_amount5b, 2) }}</td>
                    <td class="text-right">{{ $subgl_amount5c == 0 ? '' : number_format($subgl_amount5c, 2) }}</td>
                @endforeach
            @else
                <td colspan="12"></td>
            @endif
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="12">&nbsp;</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        @php
            $netaftertax1 = floatval($netbeftax1 - $subbg_amount5);
            $netaftertax2 = floatval($netbeftax2 - $subgl_amount5);
            $netaftertax3 = floatval($netbeftax3 + $subvariance5);
            $netaftertax4 = $netaftertax3 == 0 ? 0 : floatval(($netaftertax3 / $netaftertax1) * 100);

            $netaftertax1a = floatval($netbeftax1a - $subbg_amount5a);
            $netaftertax2a = floatval($netbeftax2a - $subgl_amount5a);
            $netaftertax3a = floatval($netbeftax3a + $subvariance5a);
            $netaftertax4a = $netaftertax3a == 0 ? 0 : floatval(($netaftertax3a / $netaftertax1a) * 100);

            $netaftertax1b = floatval($netbeftax1b - $subgl_amount5b);
            $netaftertax1c = floatval($netbeftax1c - $subgl_amount5c);
        @endphp
        <tr class="font-bold">
            <td colspan="2">NET INCOME AFTER TAX</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax1, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax2, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax3, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax4, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax1a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax2a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax3a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax4a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax1b, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($netaftertax1c, 2) }}</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 40) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
    </table>
</body>

</html>
