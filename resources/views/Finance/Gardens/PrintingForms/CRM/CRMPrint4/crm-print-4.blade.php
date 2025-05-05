<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 80px 25px;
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

        @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main', [
            'header' => $header,
        ])

<table cellspacing='0' cellpadding='0' style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:20mm; color:#222; border-collapse: collapse;" border='1'>

    <tr>
        <th rowspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">CONTRACT NUMBER</th>
        <th colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">SL</th>
        <th colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">CRM</th>
        <th colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">DIFFERENCE</th>
    </tr>
    <tr>
        <th width='68' height='16' style="text-align:center; vertical-align:middle;">LOT / EPI</th>
        <th width='68' height='16' style="text-align:center; vertical-align:middle;">PLAN</th>
        <th width='68' height='16' style="text-align:center; vertical-align:middle;">LOT / EPI</th>
        <th width='68' height='16' style="text-align:center; vertical-align:middle;">PLAN</th>
        <th width='68' height='16' style="text-align:center; vertical-align:middle;">LOT / EPI</th>
        <th width='68' height='16' style="text-align:center; vertical-align:middle;">PLAN</th>
    </tr>
        @foreach ($arrsl as $row)
        <tr>
            @php
                $contno = $row["contno"];
                $RunBal = $row["RunBal"];
                $RunBalTriv = $row["RunBalTriv"];
                $EndBal = $row["EndBal"];
                $TrivEndBal = $row["TrivEndBal"];
                $difflot = $row["difflot"];
                $diffplan = $row["diffplan"];
            @endphp
            <td width=88 align='left'>{{ $contno }}</td>
            <td width=88 align='right'>{{ number_format($RunBal, 2) }}</td>
            <td width=88 align='right'>{{ number_format($RunBalTriv, 2) }}</td>
            <td width=88 align='right'>{{ number_format($EndBal, 2) }}</td>
            <td width=88 align='right'>{{ number_format($TrivEndBal, 2) }}</td>
            <td width=88 align='right'><b>{{ number_format($difflot, 2) }}</b></td>
            <td width=88 align='right'><b>{{ number_format($diffplan, 2) }}</b></td>
        </tr>
        @endforeach

</table>


        <table
            style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:20mm; color:#222; border:none; border-collapse:collapse;">

            @php
                $parts = explode(':', $crjchk);
            @endphp

            <tr>
                <td colspan="7">
                    &nbsp;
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

        @include('Finance.components.page-footer', ['footer_details' => $footer_details])

    </page>
</body>

</html>
