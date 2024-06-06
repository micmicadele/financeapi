<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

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

        @include('Finance.PrintingForms.CRM.Branch.components.crm4-header-main', [
            'header' => $header,
        ])

        <table style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;">

            @foreach ($arrsl as $row)
                @php
                    $contno = $row['contno'];
                    $RunBal = $row['RunBal'];
                    $RunBalTriv = $row['RunBalTriv'];
                    $EndBal = $row['EndBal'];
                    $TrivEndBal = $row['TrivEndBal'];
                    $difflot = $row['difflot'];
                    $diffplan = $row['diffplan'];
                @endphp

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
                <td width="30mm" align='right'><b>{{ $tRunBal ? number_format($tRunBal, 2) : '-' }}</b></td>
                <td width="30mm" align='right'><b>{{ $tRunBalTriv ? number_format($tRunBalTriv, 2) : '-' }}</b></td>
                <td width="30mm" align='right'><b>{{ $tEndBal ? number_format($tEndBal, 2) : '-' }}</b></td>
                <td width="30mm" align='right'><b>{{ $tTrivEndBal ? number_format($tTrivEndBal, 2) : '-' }}</b></td>
                <td width="30mm" align='right'><b>{{ $tdifflot ? number_format($tdifflot, 2) : '-' }}</b></td>
                <td width="30mm" align='right'><b>{{ $tdiffplan ? number_format($tdiffplan, 2) : '-' }}</b></td>
            </tr>

            @php
                $parts = explode(':', $crjchk);
            @endphp

            <tr>
                <td colspan="7">
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan="7">
                    <p>{{ $parts[0] }}</p>
                </td>
            </tr>
            <tr>
                <td colspan="7" style="text-align: justify">
                    <p>{{ $parts[1] }}</p>
                </td>
            </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_remarks' => ''])

    </page>
</body>

</html>
