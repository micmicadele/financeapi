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
            height: 60px;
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

        tr.section-total {
            page-break-inside: avoid;
            page-break-after: avoid;
        }

        tr.section-header {
            page-break-after: avoid;
        }

        .no-break {
            page-break-inside: avoid;
        }

        td {
            line-height: 1;
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-liabilities-header',
            [
                'header' => $header,
            ]
        )

        <table style="font-size:10px; position:relative; width:100%; height:7mm; top:20mm; color:#222;">

            @php
                $stotal = $stotal1 = $stotal2 = 0;
                $print_total = $print_total1 = $print_total2 = 0;
            @endphp

            <tr class="section-header">
                <td colspan=5><b>CURRENT LIABILITIES</b></td>
            </tr>

            @if (count($body1) > 0)

                @php
                    $ttotal = $ttotal1 = $ttotal2 = 0;
                @endphp

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                @foreach ($body1 as $row)
                    @php
                        $acctcode = trim($row['acctcode']);
                        $acctname = trim($row['acctname']);
                        $subacctname = trim($row['subacctname']);
                        $total = floatval($row['total']);
                        $total1 = floatval($row['total1']);
                        $total2 = floatval($row['total2']);

                        $ttotal += $total;
                        $ttotal1 += $total1;
                        $ttotal2 += $total2;

                        $print_total += $total;
                        $print_total1 += $total1;
                        $print_total2 += $total2;
                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='210'>{{ $acctname }}</td>
                        <td width='80' align='right'>{{ $total == 0 ? '-' : number_format($total, 2) }}</td>
                        <td width='80' align='right'>{{ $total1 == 0 ? '-' : number_format($total1, 2) }} </td>
                        <td width='80' align='right'>{{ $total2 == 0 ? '-' : number_format($total2, 2) }}</td>
                    </tr>
                @endforeach

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                <tr class="section-total">
                    <td width='25'>&nbsp;</td>
                    <td width='210'><b>TOTAL</b></td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $ttotal == 0 ? '-' : number_format($ttotal, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $ttotal1 == 0 ? '-' : number_format($ttotal1, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $ttotal2 == 0 ? '-' : number_format($ttotal2, 2) }}</b>
                    </td>
                </tr>

                <tr>
                    <td colspan=5 height=4></td>
                </tr>
            @else
                <tr>
                    <td colspan=5 height=4></td>
                </tr>
            @endif

            <tr class="section-header">
                <td colspan=5><b>NON CURRENT LIABILITIES</b></td>
            </tr>

            @if (count($body2) > 0)
                @php
                    $ttotal = $ttotal1 = $ttotal2 = 0;
                @endphp

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                @foreach ($body2 as $row)
                    @php
                        $acctcode = trim($row['acctcode']);
                        $acctname = trim($row['acctname']);
                        $total = floatval($row['total']);
                        $total1 = floatval($row['total1']);
                        $total2 = floatval($row['total2']);

                        $ttotal += $total;
                        $ttotal1 += $total1;
                        $ttotal2 += $total2;

                        $print_total += $total;
                        $print_total1 += $total1;
                        $print_total2 += $total2;
                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='210'>{{ $acctname }}</td>
                        <td width='80' align='right'>{{ $total == 0 ? '-' : number_format($total, 2) }}</td>
                        <td width='80' align='right'>{{ $total1 == 0 ? '-' : number_format($total1, 2) }} </td>
                        <td width='80' align='right'>{{ $total2 == 0 ? '-' : number_format($total2, 2) }}</td>
                    </tr>
                @endforeach

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                <tr class="section-total">
                    <td width='25'>&nbsp;</td>
                    <td width='210'><b>TOTAL</b></td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $ttotal == 0 ? '-' : number_format($ttotal, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $ttotal1 == 0 ? '-' : number_format($ttotal1, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $ttotal2 == 0 ? '-' : number_format($ttotal2, 2) }}</b>
                    </td>
                </tr>

                <tr>
                    <td colspan=5 height=4></td>
                </tr>
            @else
                <tr>
                    <td colspan=5 height=4>&nbsp;</td>
                </tr>
            @endif

            <tr class="section-header">
                <td colspan=5><b>SHAREHOLDERS EQUITY</b></td>
            </tr>

            @if (count($body3) > 0)
                @php
                    $ttotal = $ttotal1 = $ttotal2 = 0;
                @endphp

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                @foreach ($body3 as $row)
                    @php
                        $acctcode = trim($row['acctcode']);
                        $acctname = trim($row['acctname']);
                        $total = floatval($row['total']);
                        $total1 = floatval($row['total1']);
                        $total2 = floatval($row['total2']);

                        $ttotal += $total;
                        $ttotal1 += $total1;
                        $ttotal2 += $total2;

                        $print_total += $total;
                        $print_total1 += $total1;
                        $print_total2 += $total2;
                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='210'>{{ $acctname }}</td>
                        <td width='80' align='right'>{{ $total == 0 ? '-' : number_format($total, 2) }}</td>
                        <td width='80' align='right'>{{ $total1 == 0 ? '-' : number_format($total1, 2) }} </td>
                        <td width='80' align='right'>{{ $total2 == 0 ? '-' : number_format($total2, 2) }}</td>
                    </tr>
                @endforeach

                @php
                    $stotal += $ttotal;
                    $stotal1 += $ttotal1;
                    $stotal2 += $ttotal2;
                @endphp
            @endif

            @if (count($body4) > 0)
                @php
                    $tctotal = $tctotal1 = $tctotal2 = 0;
                    $tcadjtotal = $tcadjtotal1 = $tcadjtotal2 = 0;
                @endphp

                @foreach ($body4 as $row)
                    @php
                        $acctcode = trim($row['acctcode']);
                        $acctname = trim($row['acctname']);
                        $ctotal = floatval($row['total']);
                        $ctotal1 = floatval($row['total1']);
                        $ctotal2 = floatval($row['total2']);

                        $tctotal += $ctotal;
                        $tctotal1 += $ctotal1;
                        $tctotal2 += $ctotal2;

                        $tcadjtotal += $ctotal;
                        $tcadjtotal1 += $ctotal1;
                        $tcadjtotal2 += $ctotal2;

                        $print_total += $ctotal;
                        $print_total1 += $ctotal1;
                        $print_total2 += $ctotal2;
                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='210'>{{ $acctname }}</td>
                        <td width='80' align='right'>
                            {{ $ctotal == 0 ? '-' : number_format($ctotal, 2) }}
                        </td>
                        <td width='80' align='right'>
                            {{ $ctotal1 == 0 ? '-' : number_format($ctotal1, 2) }}
                        </td>
                        <td width='80' align='right'>
                            {{ $ctotal2 == 0 ? '-' : number_format($ctotal2, 2) }}
                        </td>
                    </tr>
                @endforeach
            @endif

            @if (count($body5) > 0)
                @php
                    $tnet = $tnet1 = $tnet2 = 0;
                @endphp

                @foreach ($body5 as $row)
                    @php
                        $acctcode = trim($row['acctcode']);
                        $acctname = trim($row['acctname']);
                        $ctotal = floatval($row['total']);
                        $ctotal1 = floatval($row['total1']);
                        $ctotal2 = floatval($row['total2']);

                        $tnet += $ctotal;
                        $tnet1 += $ctotal1;
                        $tnet2 += $ctotal2;

                        $print_total += $ctotal;
                        $print_total1 += $ctotal1;
                        $print_total2 += $ctotal2;
                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='210'>{{ $acctname }}</td>
                        <td width='80' align='right'>{{ $ctotal == 0 ? '-' : number_format($ctotal, 2) }}</td>
                        <td width='80' align='right'>{{ $ctotal1 == 0 ? '-' : number_format($ctotal1, 2) }} </td>
                        <td width='80' align='right'>{{ $ctotal2 == 0 ? '-' : number_format($ctotal2, 2) }}</td>
                    </tr>
                @endforeach

                @php
                    $cendtotal = $tcadjtotal + $tnet;
                    $cendtotal1 = $tcadjtotal1 + $tnet1;
                    $cendtotal2 = $tcadjtotal2 + $tnet2;

                    $stotal += $cendtotal;
                    $stotal1 += $cendtotal1;
                    $stotal2 += $cendtotal2;
                @endphp

                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='210'>CUMULATIVE EARNINGS - ENDING</td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $cendtotal == 0 ? '-' : number_format($cendtotal, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $cendtotal1 == 0 ? '-' : number_format($cendtotal1, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $cendtotal2 == 0 ? '-' : number_format($cendtotal2, 2) }}</b>
                    </td>
                </tr>

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='210'><b>TOTAL</b></td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $stotal == 0 ? '-' : number_format($stotal, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $stotal1 == 0 ? '-' : number_format($stotal1, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 1px solid #333;'>
                        <b>{{ $stotal2 == 0 ? '-' : number_format($stotal2, 2) }}</b>
                    </td>
                </tr>

                <tr>
                    <td colspan=5 height=4></td>
                </tr>

                <tr class="section-total">
                    <td width='210' colspan=2><b>TOTAL LIABILITIES AND SHAREHOLDERS EQUITY</b></td>
                    <td width='80' align='right' style='border-top: 4px double #333;'>
                        <b>{{ $print_total == 0 ? '-' : number_format($print_total, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 4px double #333;'>
                        <b>{{ $print_total1 == 0 ? '-' : number_format($print_total1, 2) }}</b>
                    </td>
                    <td width='80' align='right' style='border-top: 4px double #333;'>
                        <b>{{ $print_total2 == 0 ? '-' : number_format($print_total2, 2) }}</b>
                    </td>
                </tr>

            @endif

        </table>

        @include('Finance.components.page-footer', ['footer_details' => $header])
    </page>
</body>

</html>
