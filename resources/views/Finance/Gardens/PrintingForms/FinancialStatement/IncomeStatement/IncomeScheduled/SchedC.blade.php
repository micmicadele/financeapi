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
            bottom: -13mm;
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
        $subbg_amount1 = $subgl_amount1 = $subbg_amount1a = $subgl_amount1a = $subgl_amount1b = $subgl_amount1c = 0;
    @endphp
    <table class="w-full border-spacing-none text-sm">
        @foreach ($array as $obj)
            @php
                $acctname = $obj['acctname'];
                $bg_amount = $obj['bg_amount'];
                $gl_amount = $obj['gl_amount'];
                $variance = $obj['variance'];
                $percentage = $obj['percentage'];
                $bg_amount2 = $obj['bg_amount2'];
                $gl_amount2 = $obj['gl_amount2'];
                $variance2 = $obj['variance2'];
                $percentage2 = $obj['percentage2'];
                $gl_amount3 = $obj['gl_amount3'];
                $gl_amount4 = $obj['gl_amount4'];

                $subbg_amount1 += $bg_amount;
                $subgl_amount1 += $gl_amount;

                $subbg_amount1a += $bg_amount2;
                $subgl_amount1a += $gl_amount2;

                $subgl_amount1b += $gl_amount3;
                $subgl_amount1c += $gl_amount4;

                $subvariance1 = floatval($subbg_amount1 - $subgl_amount1);
                $subpercentage1 = $subvariance1 == 0 ? 0 : floatval(($subvariance1 / $subbg_amount1) * 100);

                $subvariance1a = floatval($subbg_amount1a - $subgl_amount1a);
                $subpercentage1a = $subvariance1a == 0 ? 0 : floatval(($subvariance1a / $subbg_amount1a) * 100);
                $rowcount += intval(strlen($acctname) / 32) + 1;
                if ($rowcount >= 36) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp
            @if ($rowcount == 0 || $count == 0)
                @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
                @php
                    $count++;
                @endphp
            @endif

            <tr>
                <td class="pl-sm" colspan="2" width="20%">{{ $acctname }}</td>
                <td width="8%" class="text-right">{{ number_format($bg_amount, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($gl_amount, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($variance, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($percentage, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($bg_amount2, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($gl_amount2, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($variance2, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($percentage2, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($gl_amount3, 2) }}</td>
                <td width="8%" class="text-right">{{ number_format($gl_amount4, 2) }}</td>
            </tr>
        @endforeach
        @php
            $rowcount++;
            if ($rowcount >= 36) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="12">
                <hr />
            </td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 36) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
        @endphp
        <tr>
            <td colspan="11">&nbsp;</td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 36) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
    @endphp
        <tr>
            <td colspan="11" style="padding:0;">
                <table style="width:109%; border-collapse:collapse; page-break-inside: avoid;">
                    {{-- <tr><td colspan="12"><hr /></td></tr>
                    <tr><td colspan="12" style="padding-top:1px;"><hr style="margin:0;border:0;border-top:1px solid #000;"></td></tr> --}}
                        <td class="font-bold" style="padding-top:2px; width:20%;">TOTAL MARKETING AND SELLING EXPENSES</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subbg_amount1, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subgl_amount1, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subvariance1, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subpercentage1, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subbg_amount1a, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subgl_amount1a, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subvariance1a, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subpercentage1a, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subgl_amount1b, 2) }}</td>
                        <td class="text-right border-bottom-double" style="width:8%;">{{ number_format($subgl_amount1c, 2) }}</td>
        </tr>
    </table>
</body>

</html>
