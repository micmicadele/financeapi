<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER</title>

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
    @php
        // initialize
        $rowcounter = 0;
        sort($arrsl);

        $tRunBal = $tRunBalTriv = $tEndBal = $tTrivEndBal = $tdifflot = $tdiffplan = 0;
    @endphp

    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <table style="font-size:11px; position:relative; width:340mm; height:7mm; left:0mm; top:25mm;">
            @foreach ($arrsl as $row)
                @php
                    $contno = $row['contno'];
                    $RunBal = $row['RunBal'];
                    $RunBalTriv = $row['RunBalTriv'];
                    $EndBal = $row['EndBal'];
                    $TrivEndBal = $row['TrivEndBal'];
                    $difflot = $row['difflot'];
                    $diffplan = $row['diffplan'];

                    $rowcounter++;
                    $modulo = $rowcounter % 2;
                @endphp

                @if ($modulo == 0)
                    <tr style='background-color:#EAEDED;'>
                    @else
                    <tr style='background-color:#F8F9F9;'>
                @endif

                <td width="85mm" align='left'>{{ $contno }}</td>
                <td width="42.5mm" align='right'>{{ number_format($RunBal, 2) }}</td>
                <td width="42.5mm" align='right'>{{ number_format($RunBalTriv, 2) }}</td>
                <td width="42.5mm" align='right'>{{ number_format($EndBal, 2) }}</td>
                <td width="42.5mm" align='right'>{{ number_format($TrivEndBal, 2) }}</td>
                <td width="42.5mm" align='right'><b>{{ number_format($difflot, 2) }}</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($diffplan, 2) }}</b></td>
                </tr>


                @if ($rowcounter % 30 == 0)
        </table>

        <div style="page-break-after: always; "></div>

        <table style="font-size:11px; position:relative; width:340mm; height:7mm; left:0mm; top:0mm;">

            <tr>
                <th rowspan='2' width='85mm' height='20' style='text-align:center;' bgcolor='#C0C0C0'>
                    CONTRACT NUMBER
                </th>
                <th colspan='2' width='85mm' height='20' style='text-align:center;' bgcolor='#C0C0C0'>SL
                </th>
                <th colspan='2' width='85mm' height='20' style='text-align:center;' bgcolor='#C0C0C0'>
                    CRM</th>
                <th colspan='2' width='85mm' height='20' style='text-align:center;' bgcolor='#C0C0C0'>
                    DIFFERENCE
                </th>
            </tr>
            <tr>
                <th width='42.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    LOT / EPI
                </th>
                <th width='42.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    PLAN
                </th>
                <th width='42.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    LOT / EPI
                </th>
                <th width='42.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    PLAN</th>
                <th width='42.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    LOT / EPI
                </th>
                <th width='42.5mm' height='16' style='text-align:center;' bgcolor='#C0C0C0'>
                    PLAN
                </th>
            </tr>
            @endif
            @php
                $tRunBal += $RunBal;
                $tRunBalTriv += $RunBalTriv;
                $tEndBal += $EndBal;
                $tTrivEndBal += $TrivEndBal;
                $tdifflot += $difflot;
                $tdiffplan += $diffplan;
            @endphp
            @endforeach

            <tr>
                <td>&nbsp;</td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
                <td align='center' style='border-top: 4px double #333;'></td>
            </tr>
            <tr>
                <td width="85mm" align='right'><b>TOTAL</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($tRunBal, 2) }}</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($tRunBalTriv, 2) }}</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($tEndBal, 2) }}</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($tTrivEndBal, 2) }}</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($tdifflot, 2) }}</b></td>
                <td width="42.5mm" align='right'><b>{{ number_format($tdiffplan, 2) }}</b></td>
            </tr>
            </tr>
            <tr>
                <td colspan="7" align='center' style='border-top: 4px double #333; margin-top: 9px;'></td>
            </tr>
            @php
                $parts = explode(':', $crjchk);
            @endphp
            <tr>
                <td colspan="7">
                    <p>{{ $parts[0] }}</p>
                </td>
            </tr>
            <tr>
                <td colspan="7">
                    <p>{{ $parts[1] }}</p>
                </td>
            </tr>
        </table>

        <footer>
            <table style="width:343mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        {{-- <strong class="page-number"></strong> --}}
                    </td>
                </tr>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
