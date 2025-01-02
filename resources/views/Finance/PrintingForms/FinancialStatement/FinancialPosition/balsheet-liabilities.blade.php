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

        @include('Finance.PrintingForms.CRM.components.epi-header-main', [
            'header' => $header,
        ])

        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
            @php
                $ttotal = $ttotal1 = $ttotal2 = 0;
                $print_total = $print_total1 = $print_total2 = 0;
            @endphp

            <tr>
                <td colspan=5><b>CURRENT LIABILITIES</b></td>
            </tr>
            <tr>
                <td colspan=5>&nbsp;</td>
            </tr>

            @foreach ($disarray1 as $row)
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

                    if ($total == 0) {
                        $total = '-';
                    } else {
                        $total = number_format($total, 2);
                    }
                    if ($total1 == 0) {
                        $total1 = '-';
                    } else {
                        $total1 = number_format($total1, 2);
                    }
                    if ($total2 == 0) {
                        $total2 = '-';
                    } else {
                        $total2 = number_format($total2, 2);
                    }
                @endphp

                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='558'>{{ $acctname }}</td>
                    <td width='130' align='right'>{{ $total }}</td>
                    <td width='130' align='right'>{{ $total1 }} </td>
                    <td width='130' align='right'>{{ $total2 }}</td>
                </tr>

                @php
                    if ($ttotal == 0) {
                        $ttotal = '-';
                    } else {
                        $ttotal = number_format($ttotal, 2);
                    }
                    if ($ttotal1 == 0) {
                        $ttotal1 = '-';
                    } else {
                        $ttotal1 = number_format($ttotal1, 2);
                    }
                    if ($ttotal2 == 0) {
                        $ttotal2 = '-';
                    } else {
                        $ttotal2 = number_format($ttotal2, 2);
                    }
                @endphp

                <tr>
                    <td colspan=2>&nbsp;</td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                </tr>
            @endforeach

            <tr>
                <td width='25'>&nbsp;</td>
                <td width='558'><b>TOTAL</b></td>
                <td width='130' align='right'><b>{{ $ttotal }}</b></td>
                <td width='130' align='right'><b>{{ $ttotal1 }}</b></td>
                <td width='130' align='right'><b>{{ $ttotal2 }}</b></td>
            </tr>
            <tr>
                <td colspan=5>&nbsp;</td>
            </tr>

        </table>

        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
            @php
                $ttotal = $ttotal1 = $ttotal2 = 0;
            @endphp

            <tr>
                <td colspan=5><b>NON CURRENT LIABILITIES</b></td>
            </tr>
            <tr>
                <td colspan=5>&nbsp;</td>
            </tr>

            @foreach ($disarray2 as $row)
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

                    if ($total == 0) {
                        $total = '-';
                    } else {
                        $total = number_format($total, 2);
                    }
                    if ($total1 == 0) {
                        $total1 = '-';
                    } else {
                        $total1 = number_format($total1, 2);
                    }
                    if ($total2 == 0) {
                        $total2 = '-';
                    } else {
                        $total2 = number_format($total2, 2);
                    }
                @endphp

                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='558'>{{ $acctname }}</td>
                    <td width='130' align='right'>{{ $total }}</td>
                    <td width='130' align='right'>{{ $total1 }} </td>
                    <td width='130' align='right'>{{ $total2 }}</td>
                </tr>

                @php
                    if ($ttotal == 0) {
                        $ttotal = '-';
                    } else {
                        $ttotal = number_format($ttotal, 2);
                    }
                    if ($ttotal1 == 0) {
                        $ttotal1 = '-';
                    } else {
                        $ttotal1 = number_format($ttotal1, 2);
                    }
                    if ($ttotal2 == 0) {
                        $ttotal2 = '-';
                    } else {
                        $ttotal2 = number_format($ttotal2, 2);
                    }
                @endphp

                <tr>
                    <td colspan=2>&nbsp;</td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='558'><b>TOTAL</b></td>
                    <td width='130' align='right'><b>{{ $ttotal }}</b></td>
                    <td width='130' align='right'><b>{{ $ttotal1 }}</b></td>
                    <td width='130' align='right'><b>{{ $ttotal2 }}</b></td>
                </tr>
            @endforeach
        </table>

        @if (count($disarray3) > 0)
            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
                @php
                    $ttotal = $ttotal1 = $ttotal2 = 0;
                    $stotal = $stotal1 = $stotal2 = 0;
                @endphp

                <tr>
                    <td colspan=5>&nbsp;</td>
                </tr>
                <tr>
                    <td colspan=5><b>SHAREHOLDERS EQUITY</b></td>
                </tr>
                <tr>
                    <td colspan=5>&nbsp;</td>
                </tr>

                @php
                    $ttotal = $ttotal1 = $ttotal2 = 0;
                @endphp

                @foreach ($disarray3 as $row)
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

                        if ($total == 0) {
                            $total = '-';
                        } else {
                            $total = number_format($total, 2);
                        }
                        if ($total1 == 0) {
                            $total1 = '-';
                        } else {
                            $total1 = number_format($total1, 2);
                        }
                        if ($total2 == 0) {
                            $total2 = '-';
                        } else {
                            $total2 = number_format($total2, 2);
                        }

                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='558'>{{ $acctname }}</td>
                        <td width='130' align='right'>{{ $total }}</td>
                        <td width='130' align='right'>{{ $total1 }} </td>
                        <td width='130' align='right'>{{ $total2 }}</td>
                    </tr>
                @endforeach

                @php
                    $stotal += $ttotal;
                    $stotal1 += $ttotal1;
                    $stotal2 += $ttotal2;

                    if ($ttotal == 0) {
                        $ttotal = '-';
                    } else {
                        $ttotal = number_format($ttotal, 2);
                    }
                    if ($ttotal1 == 0) {
                        $ttotal1 = '-';
                    } else {
                        $ttotal1 = number_format($ttotal1, 2);
                    }
                    if ($ttotal2 == 0) {
                        $ttotal2 = '-';
                    } else {
                        $ttotal2 = number_format($ttotal2, 2);
                    }

                @endphp

                @if (count($disarray4) > 0)

                    @foreach ($disarray4 as $row)
                        @php
                            $acctcode = trim($row[acctcode]);
                            $acctname = trim($row[acctname]);
                            $ctotal = floatval($row[total]);
                            $ctotal1 = floatval($row[total1]);
                            $ctotal2 = floatval($row[total2]);

                            $tctotal += $ctotal;
                            $tctotal1 += $ctotal1;
                            $tctotal2 += $ctotal2;

                            $tcadjtotal += $ctotal;
                            $tcadjtotal1 += $ctotal1;
                            $tcadjtotal2 += $ctotal2;

                            $print_total += $ctotal;
                            $print_total1 += $ctotal1;
                            $print_total2 += $ctotal2;

                            if ($ctotal == 0) {
                                $ctotal = '-';
                            } else {
                                $ctotal = number_format($ctotal, 2);
                            }
                            if ($ctotal1 == 0) {
                                $ctotal1 = '-';
                            } else {
                                $ctotal1 = number_format($ctotal1, 2);
                            }
                            if ($ctotal2 == 0) {
                                $ctotal2 = '-';
                            } else {
                                $ctotal2 = number_format($ctotal2, 2);
                            }
                        @endphp

                        <tr>
                            <td width='25'>&nbsp;</td>
                            <td width='558'>{{ $acctname }}</td>
                            <td width='130' align='right'>{{ $ctotal }}</td>
                            <td width='130' align='right'>{{ $ctotal1 }} </td>
                            <td width='130' align='right'>{{ $ctotal2 }}</td>
                        </tr>
                    @endforeach

                    @php
                        if ($tctotal == 0) {
                            $tctotal = '-';
                        } else {
                            $tctotal = number_format($tctotal, 2);
                        }
                        if ($tctotal1 == 0) {
                            $tctotal1 = '-';
                        } else {
                            $tctotal1 = number_format($tctotal1, 2);
                        }
                        if ($tctotal2 == 0) {
                            $tctotal2 = '-';
                        } else {
                            $tctotal2 = number_format($tctotal2, 2);
                        }
                    @endphp
                @endif

            </table>
        @endif

        @if (count($disarray5) > 0)

            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">

                @foreach ($disarray5 as $row)
                    @php
                        $acctcode = trim($row[acctcode]);
                        $acctname = trim($row[acctname]);
                        $ctotal = floatval($row[total]);
                        $ctotal1 = floatval($row[total1]);
                        $ctotal2 = floatval($row[total2]);

                        $tnet += $ctotal;
                        $tnet1 += $ctotal1;
                        $tnet2 += $ctotal2;

                        $print_total += $ctotal;
                        $print_total1 += $ctotal1;
                        $print_total2 += $ctotal2;

                        if ($ctotal == 0) {
                            $ctotal = '-';
                        } else {
                            $ctotal = number_format($ctotal, 2);
                        }
                        if ($ctotal1 == 0) {
                            $ctotal1 = '-';
                        } else {
                            $ctotal1 = number_format($ctotal1, 2);
                        }
                        if ($ctotal2 == 0) {
                            $ctotal2 = '-';
                        } else {
                            $ctotal2 = number_format($ctotal2, 2);
                        }
                    @endphp

                    <tr>
                        <td width='25'>&nbsp;</td>
                        <td width='558'>{{ $acctname }}</td>
                        <td width='130' align='right'>{{ $ctotal }}</td>
                        <td width='130' align='right'>{{ $ctotal1 }} </td>
                        <td width='130' align='right'>{{ $ctotal2 }}</td>
                    </tr>
                @endforeach

                @php
                    $cendtotal = $tcadjtotal + $tnet;
                    $cendtotal1 = $tcadjtotal1 + $tnet1;
                    $cendtotal2 = $tcadjtotal2 + $tnet2;

                    $stotal += $cendtotal;
                    $stotal1 += $cendtotal1;
                    $stotal2 += $cendtotal2;

                    if ($cendtotal == 0) {
                        $cendtotal = '-';
                    } else {
                        $cendtotal = number_format($cendtotal, 2);
                    }
                    if ($cendtotal1 == 0) {
                        $cendtotal1 = '-';
                    } else {
                        $cendtotal1 = number_format($cendtotal1, 2);
                    }
                    if ($cendtotal2 == 0) {
                        $cendtotal2 = '-';
                    } else {
                        $cendtotal2 = number_format($cendtotal2, 2);
                    }
                @endphp

                <tr>
                    <td colspan=2>&nbsp;</td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='558'>CUMULATIVE EARNINGS - ENDING</td>
                    <td width='130' align='right'><b>{{ $cendtotal }}</b></td>
                    <td width='130' align='right'><b>{{ $cendtotal1 }}</b></td>
                    <td width='130' align='right'><b>{{ $cendtotal2 }}</b></td>
                </tr>

                @php
                    if ($stotal == 0) {
                        $stotal = '-';
                    } else {
                        $stotal = number_format($stotal, 2);
                    }
                    if ($stotal1 == 0) {
                        $stotal1 = '-';
                    } else {
                        $stotal1 = number_format($stotal1, 2);
                    }
                    if ($stotal2 == 0) {
                        $stotal2 = '-';
                    } else {
                        $stotal2 = number_format($stotal2, 2);
                    }
                @endphp

                <tr>
                    <td colspan=2>&nbsp;</td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                    <td width='130'>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='558'><b>TOTAL</b></td>
                    <td width='130' align='right'><b>{{ $stotal }}</b></td>
                    <td width='130' align='right'><b>{{ $stotal1 }}</b></td>
                    <td width='130' align='right'><b>{{ $stotal2 }}</b></td>
                </tr>

                @php
                    if ($print_total == 0) {
                        $print_total = '-';
                    } else {
                        $print_total = number_format($print_total, 2);
                    }
                    if ($print_total1 == 0) {
                        $print_total1 = '-';
                    } else {
                        $print_total1 = number_format($print_total1, 2);
                    }
                    if ($print_total2 == 0) {
                        $print_total2 = '-';
                    } else {
                        $print_total2 = number_format($print_total2, 2);
                    }
                @endphp

                <tr>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td width='585' colspan=2><b>TOTAL LIABILITIES AND SHAREHOLDERS EQUITY</b></td>
                    <td width='130' align='right'><b>{{ $print_total }}</b></td>
                    <td width='130' align='right'><b>{{ $print_total1 }}</b></td>
                    <td width='130' align='right'><b>{{ $print_total2 }}</b></td>
                </tr>
                <tr>
                    <td width='25'>&nbsp;</td>
                    <td width='558'>&nbsp;</td>
                    <td align='center' style='border-top: 4px double #333;'></td>
                    <td align='center' style='border-top: 4px double #333;'></td>
                    <td align='center' style='border-top: 4px double #333;'></td>
                </tr>

            </table>
        @endif

        @include('Finance.components.page-footer', ['footer_details' => []])
    </page>
</body>

</html>
