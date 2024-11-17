<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPTS JOURNAL</title>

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

        <table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>

            @foreach ($crjdata as $row)
                @if (trim($row['orsrc']) == $dis_source)
                    @php
                        $rowcounter++;
                        $dis_acde = trim($row['acctcode']);
                        $dis_evat = 0;
                    @endphp

                    @if (trim($row['orstatus']) == 'CANCELLED')
                        @php $contnumprint = $row['orstatus'];  @endphp
                    @else
                        @php $contnumprint = $row["contnum"]; @endphp
                    @endif

                    @php $modulo = $rowcounter % 2; @endphp

                    @if ($modulo == 0)
                        <tr style='background-color:#ddd;'>
                        @else
                        <tr style='background-color:#fff;'>
                    @endif

                    @php
                        $arr_intvat = explode('<br>', $row['intvat']);
                        $arr_sunvat = explode('<br>', $row['sunvat']);
                    @endphp

                    @foreach ($arr_intvat as $x1)
                        @php
                            $dis_evat += round(floatval(str_replace(',', '', $x1)), 2);
                            $grandevat += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @foreach ($arr_sunvat as $x1)
                        @php
                            $dis_evat += round(floatval(str_replace(',', '', $x1)), 2);
                            $grandevat += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @if ($dis_evat == 0)
                        @php $myevat = '-'; @endphp
                    @else
                        @php $myevat = number_format($dis_evat, 2);  @endphp
                    @endif

                    <td width=60 valign='top' align='center'>{{ $row['ordate'] }}</td>
                    <td width=60 valign='top' align='center'>{{ $row['ornum'] }}</td>
                    <td width=85 valign='top' align='center'>$contnumprint</td>
                    <td width=165 valign='top' align='center'>{{ $row['payee'] }}</td>
                    <td width=90 valign='top'>{{ $row['paytype'] }}</td>
                    <td width=80 valign='top' align='right'>{{ $row['principal'] }}</td>
                    <td width=80 valign='top' align='right'>{{ $row['interest'] }}</td>
                    <td width=10>&nbsp;</td>
                    <td width=90 valign='top'>{{ $row['acctcode'] }}</td>
                    <td width=80 valign='top' align='right'>{{ $row['debit'] }}</td>
                    <td width=80 valign='top' align='right'>{{ $row['credit'] }}</td>
                    <td width=60 valign='top' align='right'>{{ $myevat }}</td>
                    </tr>
                    <tr>
                        <td colspan=11>&nbsp;</td>
                    </tr>

                    @php
                        $disprin = explode('<br>', $row['principal']);
                        $disinte = explode('<br>', $row['interest']);
                        $disdr1 = explode('<br>', $row['debit']);
                        $discr1 = explode('<br>', $row['credit']);
                    @endphp

                    @foreach ($disprin as $x1)
                        @php
                            $totalprincipal += round(floatval(str_replace(',', '', $x1)), 2);
                            $detailpri += round(floatval(str_replace(',', '', $x1)), 2);
                            $grandcr += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @foreach ($disinte as $x1)
                        @php
                            $totalinterest += round(floatval(str_replace(',', '', $x1)), 2);
                            $detailint += round(floatval(str_replace(',', '', $x1)), 2);
                            $grandcr += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @foreach ($disdr1 as $x1)
                        @php
                            $detaildr += round(floatval(str_replace(',', '', $x1)), 2);
                            $granddr += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @foreach ($discr1 as $x1)
                        @php
                            $detailcr += round(floatval(str_replace(',', '', $x1)), 2);
                            $grandcr += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach
                @endif
            @endforeach

            <tr>
                <td colspan=5>&nbsp;</td>
                <td colspan=8>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan=5 align='right'><b>TOTAL</b></td>
                <td align='right'><b>{{ number_format($detailpri, 2) }}</b></td>
                <td align='right'><b>{{ number_format($detailint, 2) }}</b></td>
                <td colspan=2>&nbsp;</td>
                <td align='right'><b>{{ number_format($detaildr, 2) }}</b></td>
                <td align='right'><b>{{ number_format($detailcr, 2) }}</b></td>
                <td align='right'><b>{{ number_format($grandevat, 2) }}</b></td>
            </tr>

        </table>

    </page>
</body>

</html>
