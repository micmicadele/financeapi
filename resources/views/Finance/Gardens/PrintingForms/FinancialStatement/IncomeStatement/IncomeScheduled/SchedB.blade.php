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
        $tempname = '';
        $xacctname = '';
        $subbg_amount1 = $subgl_amount1 = $subbg_amount1a = $subgl_amount1a = $subgl_amount1b = $subgl_amount1c = $subpercentage1 = $subpercentage1a = $subvariance1 = $subvariance1a = 0;
        $tbg_amount1 = $tgl_amount1 = $tbg_amount1a = $tgl_amount1a = $tgl_amount1b = $tgl_amount1c = $tvariance1 = $tvariance1a = $tpercentage1 = $tpercentage1a = 0;
    @endphp
    <table class="w-full border-spacing-none text-sm">

        @foreach ($array as $obj)
            @if ($rowcount == 0)
                @include('Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.components.soi-all-header')
            @endif
            @php
                $xacctcode = substr($obj['acctcode'], 0, 3);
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

                switch ($xacctcode) {
                    case 501:
                        $xacctname = 'ON SALES';
                        break;
                    case 502:
                        $xacctname = 'ON INSTALLMENT COLLECTION';
                        break;
                    case 503:
                        $xacctname = 'ON INTERNMENT';
                        break;
                    default:
                        $xacctname = '';
                        break;
                }

                if ($tempname != $xacctname) {
                    if ($count > 0) {
                        echo '<tr><td></td><td colspan="11"><hr /></td></tr>';
                        echo '<tr>';
                        echo '<td class="text-right font-bold" colspan="2">TOTAL</td>';
                        echo '<td class="text-right">' . number_format($subbg_amount1, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subgl_amount1, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subvariance1, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subpercentage1, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subbg_amount1a, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subgl_amount1a, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subvariance1a, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subpercentage1a, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subgl_amount1b, 2) . '</td>';
                        echo '<td class="text-right">' . number_format($subgl_amount1c, 2) . '</td>';
                        echo '</tr>';
                        echo '<tr><td colspan="11">&nbsp;</td></tr>';
                        $tvariance1 += $subvariance1;
                        $tvariance1a += $subvariance1a;
                        $tpercentage1 += $subpercentage1;
                        $tpercentage1a += $subpercentage1a;
                        $rowcount++;
                    }
                    $subbg_amount1 = $subgl_amount1 = $subbg_amount1a = $subgl_amount1a = $subgl_amount1b = $subgl_amount1c = $subpercentage1 = $subpercentage1a = $subvariance1 = $subvariance1a = 0;
                    $tempname = $xacctname;
                    if ($rowcount >= 36) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $rowcount = 0;
                    }
                    echo '<tr><td colspan="11" class="font-bold">' . $xacctname . '</td></tr>';
                    $rowcount++;
                    if ($rowcount >= 36) {
                        echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                        $rowcount = 0;
                    }
                    $count++;
                }
            @endphp

            @php
                $str_len = intval(strlen($acctname) / 32);
                $rowcount += $str_len;
                if ($rowcount >= 36) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
            @endphp
            <tr>
                <td class="pl-sm" colspan="2">{{ $acctname }}</td>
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

            @php
                $rowcount++;
                if ($rowcount >= 36) {
                    echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                    $rowcount = 0;
                }
                $subbg_amount1 += $bg_amount;
                $subgl_amount1 += $gl_amount;

                $subbg_amount1a += $bg_amount2;
                $subgl_amount1a += $gl_amount2;

                $subgl_amount1b += $gl_amount3;
                $subgl_amount1c += $gl_amount4;

                $subvariance1 = floatval($subbg_amount1 - $subgl_amount1);
                $subpercentage1 =
                    $subvariance1 == 0 || $subbg_amount1 == 0 ? 0 : floatval(($subvariance1 / $subbg_amount1) * 100);

                $subvariance1a = floatval($subbg_amount1a - $subgl_amount1a);
                $subpercentage1a =
                    $subvariance1a == 0 || $subbg_amount1a == 0
                        ? 0
                        : floatval(($subvariance1a / $subbg_amount1a) * 100);

                $tbg_amount1 += $bg_amount;
                $tgl_amount1 += $gl_amount;
                $tbg_amount1a += $bg_amount2;
                $tgl_amount1a += $gl_amount2;
                $tgl_amount1b += $gl_amount3;
                $tgl_amount1c += $gl_amount4;
            @endphp
        @endforeach
        <tr>
            <td></td>
            <td colspan="11">
                <hr />
            </td>
        </tr>
        @php
            $rowcount++;
            if ($rowcount >= 36) {
                echo '<tr><td colspan="11"><div class="page_break"></div></td></tr>';
                $rowcount = 0;
            }
            $tvariance1 += $subvariance1;
            $tvariance1a += $subvariance1a;
            $tpercentage1 += $subpercentage1;
            $tpercentage1a += $subpercentage1a;
        @endphp
        <tr>
            <td class="text-right font-bold" colspan="2">TOTAL</td>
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
        <tr>
            <td colspan="11">&nbsp;</td>
        </tr>
        <tr>
            <td class="font-bold" colspan="2">TOTAL DIRECT COST</td>
            <td class="text-right border-bottom-double">{{ number_format($tbg_amount1, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tgl_amount1, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tvariance1, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tpercentage1, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tbg_amount1a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tgl_amount1a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tvariance1a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tpercentage1a, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tgl_amount1b, 2) }}</td>
            <td class="text-right border-bottom-double">{{ number_format($tgl_amount1c, 2) }}</td>
        </tr>
    </table>
</body>

</html>
