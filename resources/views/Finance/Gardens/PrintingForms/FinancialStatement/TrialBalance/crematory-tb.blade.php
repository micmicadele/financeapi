<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRIAL BALANCE - CREMATORY</title>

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
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance.components.crematory-header-main',
            [
                'header' => $header,
            ]
        )

        @php
            // initialize
            $posted = 1;
            $rowcounter = 0;
            $total_data = count($body);
            $totalcrjdr = $totalcrjcr = $totaldvdr = $totaldvcr = $totaljvdr = $totaljvcr = $totalcrbdr = $totalcrbcr = $totalbbdr = $totalbbcr = $totalebdr = $totalebcr = 0;
        @endphp

        <table border=1
            style="font-size:10px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
            @foreach ($body as $row)
                @php
                    $disacctcode = trim($row['acctcode']);
                    $disacctname = trim($row['acctname']);
                    $num_bbdr = floatval($row['bbdr']) == 0 ? '' : number_format(floatval($row['bbdr']), 2);
                    $num_bbcr = floatval($row['bbcr']) == 0 ? '' : number_format(floatval($row['bbcr']), 2);
                    $num_crjdr = floatval($row['crjdr']) == 0 ? '' : number_format(floatval($row['crjdr']), 2);
                    $num_crjcr = floatval($row['crjcr']) == 0 ? '' : number_format(floatval($row['crjcr']), 2);
                    $num_dvdr = floatval($row['dvdr']) == 0 ? '' : number_format(floatval($row['dvdr']), 2);
                    $num_dvcr = floatval($row['dvcr']) == 0 ? '' : number_format(floatval($row['dvcr']), 2);
                    $num_jvdr = floatval($row['jvdr']) == 0 ? '' : number_format(floatval($row['jvdr']), 2);
                    $num_jvcr = floatval($row['jvcr']) == 0 ? '' : number_format(floatval($row['jvcr']), 2);
                    $num_crbdr = floatval($row['crbdr']) == 0 ? '' : number_format(floatval($row['crbdr']), 2);
                    $num_crbcr = floatval($row['crbcr']) == 0 ? '' : number_format(floatval($row['crbcr']), 2);

                    $acct_name_length = strlen($row['acctname']);

                    if ($acct_name_length > 35) {
                        $rowcounter += 2;
                    } else {
                        $rowcounter++;
                    }
                @endphp

                @if (
                    $num_bbdr == 0 &&
                        $num_bbcr == 0 &&
                        $num_crjdr == 0 &&
                        $num_crjcr == 0 &&
                        $num_dvdr == 0 &&
                        $num_dvcr == 0 &&
                        $num_jvdr == 0 &&
                        $num_jvcr == 0 &&
                        $num_crbdr == 0 &&
                        $num_crbcr == 0)
                    @php continue; @endphp
                @endif

                @php
                    $totalbbdr += round(floatval($row['bbdr']), 2);
                    $totalbbcr += round(floatval($row['bbcr']), 2);
                    $totalcrjdr += round(floatval($row['crjdr']), 2);
                    $totalcrjcr += round(floatval($row['crjcr']), 2);
                    $totaldvdr += round(floatval($row['dvdr']), 2);
                    $totaldvcr += round(floatval($row['dvcr']), 2);
                    $totaljvdr += round(floatval($row['jvdr']), 2);
                    $totaljvcr += round(floatval($row['jvcr']), 2);
                    $totalcrbdr += round(floatval($row['crbdr']), 2);
                    $totalcrbcr += round(floatval($row['crbcr']), 2);

                    $num_ebdr =
                        floatval($row['bbdr']) +
                        floatval($row['crjdr']) +
                        floatval($row['dvdr']) +
                        floatval($row['jvdr']) +
                        floatval($row['crbdr']);
                    $num_ebcr =
                        floatval($row['bbcr']) +
                        floatval($row['crjcr']) +
                        floatval($row['dvcr']) +
                        floatval($row['jvcr']) +
                        floatval($row['crbcr']);

                    if ($num_ebdr > $num_ebcr) {
                        $num_ebdr -= $num_ebcr;
                        $num_ebcr = 0;
                    } elseif ($num_ebcr > $num_ebdr) {
                        $num_ebcr -= $num_ebdr;
                        $num_ebdr = 0;
                    } else {
                        $num_ebcr = 0;
                        $num_ebdr = 0;
                    }
                    $totalebdr += $num_ebdr;
                    $totalebcr += $num_ebcr;

                    $disnum_ebdr = $num_ebdr;
                    $disnum_ebcr = $num_ebcr;

                    $num_ebdr = $num_ebdr == 0 ? '' : number_format($num_ebdr, 2);
                    $num_ebcr = $num_ebcr == 0 ? '' : number_format($num_ebcr, 2);
                @endphp

                @if ($posted == 0)
                    {{-- INSERT INTO fin_tbl_gl (brcode, acctcode, debit, credit, begbaldate) VALUES ('$brcode', '$disacctcode', $disnum_ebdr, $disnum_ebcr, '$nextmonth') --}}
                @endif

                <tr>
                    <td width="60mm">{{ $disacctcode }}<br />{{ $disacctname }}</td>
                    <td width="20mm" align='right'>{{ $num_bbdr }}</td>
                    <td width="20mm" align='right'>{{ $num_bbcr }}</td>
                    <td width="20mm" align='right'>{{ $num_crjdr }}</td>
                    <td width="20mm" align='right'>{{ $num_crjcr }}</td>
                    <td width="20mm" align='right'>{{ $num_dvdr }}</td>
                    <td width="20mm" align='right'>{{ $num_dvcr }}</td>
                    <td width="20mm" align='right'>{{ $num_jvdr }}</td>
                    <td width="20mm" align='right'>{{ $num_jvcr }}</td>
                    <td width="20mm" align='right'>{{ $num_crbdr }}</td>
                    <td width="20mm" align='right'>{{ $num_crbcr }}</td>
                    <td width="20mm" align='right'>{{ $num_ebdr }}</td>
                    <td width="20mm" align='right'>{{ $num_ebcr }}</td>
                </tr>

                @if ($rowcounter > 16 && $total_data != 16)
        </table>

        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance.components.crematory-page-cut',
            [
                'header' => $header,
            ]
        )

        @php
            $rowcounter = 0;
        @endphp
        @endif
        @endforeach

        <tr>
            <td></td>
            <td colspan="12">
                <hr />
            </td>
        </tr>
        <tr>
            <td align='center'>T O T A L</td>
            <td align='right'>{{ number_format($totalbbdr, 2) }}</td>
            <td align='right'>{{ number_format($totalbbcr, 2) }}</td>
            <td align='right'>{{ number_format($totalcrjdr, 2) }}</td>
            <td align='right'>{{ number_format($totalcrjcr, 2) }}</td>
            <td align='right'>{{ number_format($totaldvdr, 2) }}</td>
            <td align='right'>{{ number_format($totaldvcr, 2) }}</td>
            <td align='right'>{{ number_format($totaljvdr, 2) }}</td>
            <td align='right'>{{ number_format($totaljvcr, 2) }}</td>
            <td align='right'>{{ number_format($totalcrbdr, 2) }}</td>
            <td align='right'>{{ number_format($totalcrbcr, 2) }}</td>
            <td align='right'>{{ number_format($totalebdr, 2) }}</td>
            <td align='right'>{{ number_format($totalebcr, 2) }}</td>
        </tr>

        </table>

        @include('Finance.components.page-footer', ['footer_details' => []])

    </page>
</body>

</html>
