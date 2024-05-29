<!doctype html>

<html lang="en">
<meta charset="UTF-8">
{{-- crmprint4 --}}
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
        $rowcounter = 1;
        sort($arrsl);

        $tRunBal = $tRunBalTriv = $tEndBal = $tTrivEndBal = $tdifflot = $tdiffplan = 0;
    @endphp

    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        @include('Finance.PrintingForms.CRM.components.checker-header-main', [
            'header' => $header,
        ])

        <table style="font-size:12px; position:relative; width:260mm; height:7mm; left:0mm; top:25mm;">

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
                @endphp

                <tr>
                    <td width="80mm" align='left'>{{ $contno }}</td>
                    <td width="30mm" align='right'>{{ number_format($RunBal, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($RunBalTriv, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($EndBal, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($TrivEndBal, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($difflot, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($diffplan, 2) }}</td>
                </tr>

                @if ($rowcounter == 30)
                    @include('Finance.PrintingForms.CRM.components.checker-header-page-cut', [
                        'header' => $header,
                    ])
                    @php $rowcounter = 1 @endphp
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
                <td colspan="2">&nbsp;</td>
                <td colspan="6">
                    <hr />
                </td>
            </tr>
            <tr>
                <td width="80mm" align='right'><b>TOTAL</b></td>
                <td width="30mm" align='right'><b>{{ number_format($tRunBal, 2) }}</b></td>
                <td width="30mm" align='right'><b>{{ number_format($tRunBalTriv, 2) }}</b></td>
                <td width="30mm" align='right'><b>{{ number_format($tEndBal, 2) }}</b></td>
                <td width="30mm" align='right'><b>{{ number_format($tTrivEndBal, 2) }}</b></td>
                <td width="30mm" align='right'><b>{{ number_format($tdifflot, 2) }}</b></td>
                <td width="30mm" align='right'><b>{{ number_format($tdiffplan, 2) }}</b></td>
            </tr>

            @php
                $parts = explode(':', $crjchk);
            @endphp

            <tr>
                <td>
                    <hr />
                </td>
            </tr>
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

        @include('Finance.components.page-footer', [
            'footer_width' => 265,
        ])

    </page>
</body>

</html>
