<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>STATEMENT OF INCOME SCHEDULE - INTERMENT INCOME</title>
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-css')

    <style>
        @page {
            margin: 40mm 8mm 5mm;
            font-family: Helvetica;
        }

        header {
            position: fixed;
            top: -36mm;
            width: 100%;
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
    @include('Finance.components.page-footer', [
        'footer_details' => $footer,
    ])
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-scheda')

    @php
        $subbg_amount1 = $subgl_amount1 = $subbg_amount1a = $subgl_amount1a = $subgl_amount1b = $subgl_amount1c = 0;
        $totalIOMonth = $totalIOYear = 0;
        $subbg_amount2 = $subgl_amount2 = $subbg_amount2a = $subgl_amount2a = $subgl_amount2b = $subgl_amount2c = 0;
        $tbg_amount1 = $tgl_amount1 = $tvariance1 = $tpercentage1 = $tbg_amount1a = $tgl_amount1a = $tvariance1a = $tpercentage1a = $tgl_amount1b = $tgl_amount1c = 0;
    @endphp

    <table class="border-spacing-none text-sm" style="width: 70%;">
        @if (count($schedA) > 0)
            @foreach ($schedA as $itemA)
                @php
                    $bg_amount = $itemA['bg_amount'];
                    $gl_amount = $itemA['gl_amount'];
                    $bg_amount2 = $itemA['bg_amount2'];
                    $gl_amount2 = $itemA['gl_amount2'];
                    $gl_amount3 = $itemA['gl_amount3'];
                    $gl_amount4 = $itemA['gl_amount4'];

                    $subbg_amount1 += $bg_amount;
                    $subgl_amount1 += $gl_amount;

                    $subbg_amount1a += $bg_amount2;
                    $subgl_amount1a += $gl_amount2;

                    $subgl_amount1b += $gl_amount3;
                    $subgl_amount1c += $gl_amount4;
                @endphp
            @endforeach

            @php
                $subvariance1 = floatval($subgl_amount1 - $subbg_amount1);
                $subpercentage1 =
                    $subvariance1 == 0 || $subbg_amount1 == 0 ? 0 : floatval(($subvariance1 / $subbg_amount1) * 100);

                $subvariance1a = floatval($subgl_amount1a - $subbg_amount1a);
                $subpercentage1a =
                    $subvariance1a == 0 || $subbg_amount1a == 0
                        ? 0
                        : floatval(($subvariance1a / $subbg_amount1a) * 100);
                $totalIOMonth = $subgl_amount1;
                $totalIOYear = $subgl_amount1a;

                $tbg_amount1 += $subbg_amount1;
                $tgl_amount1 += $subgl_amount1;
                $tvariance1 += $subvariance1;
                $tpercentage1 += $subpercentage1;
                $tbg_amount1a += $subbg_amount1a;
                $tgl_amount1a += $subgl_amount1a;
                $tvariance1a += $subvariance1a;
                $tpercentage1a += $subpercentage1a;
                $tgl_amount1b += $subgl_amount1b;
                $tgl_amount1c += $subgl_amount1c;
            @endphp

            <tr class="font-bold">
                <td width="40%">NUMBER OF INTERMENT CASES</td>
                <td width="15%" class="text-right">{{ $header->cases }}</td>
                <td width="15%"></td>
                <td width="15%" class="text-right">{{ $header->cases1 }}</td>
                <td width="15%"></td>
            </tr>
            <tr>
                <td colspan="5">&nbsp;</td>
            </tr>
            <tr class="font-bold">
                <td width="40%">INTERMENT INCOME NET OF VAT</td>
                <td width="15%" class="text-right">{{ number_format($subgl_amount1, 2) }}</td>
                <td width="15%" class="text-right">100%</td>
                <td width="15%" class="text-right">{{ number_format($subgl_amount1a, 2) }}</td>
                <td width="15%" class="text-right">100%</td>
            </tr>
            <tr>
                <td colspan="5">&nbsp;</td>
            </tr>
        @endif

        @if (count($schedB) > 0)
            <tr class="font-bold">
                <td colspan="5">LESS: INTERMENT EXPENSE</td>
            </tr>

            @foreach ($schedB as $itemB)
                @php
                    $acctname = $itemB['acctname'];
                    $bg_amount = $itemB['bg_amount'];
                    $gl_amount = $itemB['gl_amount'];
                    $bg_amount2 = $itemB['bg_amount2'];
                    $gl_amount2 = $itemB['gl_amount2'];
                    $gl_amount3 = $itemB['gl_amount3'];
                    $gl_amount4 = $itemB['gl_amount4'];

                    $subbg_amount2 += $bg_amount;
                    $subgl_amount2 += $gl_amount;

                    $subbg_amount2a += $bg_amount2;
                    $subgl_amount2a += $gl_amount2;

                    $subgl_amount2b += $gl_amount3;
                    $subgl_amount2c += $gl_amount4;

                    $permonthVariance = ($gl_amount / $totalIOMonth) * 100;
                    $peryearVariance = ($gl_amount2 / $totalIOYear) * 100;
                @endphp

                <tr>
                    <td width="40%" style="padding-left: 1rem">{{ $acctname }}</td>
                    <td width="15%" class="text-right">{{ number_format($gl_amount, 2) }}</td>
                    <td width="15%" class="text-right">{{ number_format($permonthVariance, 2) }}%</td>
                    <td width="15%" class="text-right">{{ number_format($gl_amount2, 2) }}</td>
                    <td width="15%" class="text-right">{{ number_format($peryearVariance, 2) }}%</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="5">&nbsp;</td>
            </tr>
            <tr>
                <td class="text-right font-bold">TOTAL</td>
                <td class="text-right font-bold border-top border-bottom">{{ number_format($subgl_amount2, 2) }}</td>
                <td class="text-right font-bold border-top border-bottom">
                    {{ number_format(($subgl_amount2 / $totalIOMonth) * 100, 2) }} %</td>
                <td class="text-right font-bold border-top border-bottom">{{ number_format($subgl_amount2a, 2) }}</td>
                <td class="text-right font-bold border-top border-bottom">
                    {{ number_format(($subgl_amount2a / $totalIOYear) * 100, 2) }} %</td>
            </tr>

            <tr>
                <td colspan="5">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="5">&nbsp;</td>
            </tr>

            <tr>
                <td class="text-right font-bold">NET INTERMENT INCOME</td>
                <td class="text-right font-bold border-bottom-double">{{ number_format($totalIOMonth - $subgl_amount2, 2) }}</td>
                <td class="text-right font-bold border-bottom-double">
                    {{ number_format((($totalIOMonth - $subgl_amount2) / $totalIOMonth) * 100, 2) }}</td>
                <td class="text-right font-bold border-bottom-double">{{ number_format($totalIOYear - $subgl_amount2a, 2) }}</td>
                <td class="text-right font-bold border-bottom-double">
                    {{ number_format((($totalIOYear - $subgl_amount2a) / $totalIOYear) * 100, 2) }}</td>
            </tr>
        @endif
    </table>
</body>

</html>
