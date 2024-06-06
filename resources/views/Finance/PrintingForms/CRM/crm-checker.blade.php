<!doctype html>

<html lang="en">
<meta charset="UTF-8">
{{-- crmprint4 --}}
<title>CRM CHECKER</title>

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

        <header>
            <div
                style="position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
            </div>

            <div
                style="text-align:center;position:absolute; width:300mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
                &nbsp;&nbsp;&nbsp;<b>CONTRACT RECEIVABLE MONITORING - CHECKER</b>
            </div>

            <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:6mm;">
                <img src="eg_logo.png" width=250 height=60 />
            </div>

            <br />

            <div
                style="position:absolute; width:150mm; height:5mm; text-align:right; right:0mm; top:8mm; font-size:12px;">
                <b>{{ $header->branch_location }}</b>
            </div>

            <div style="position:absolute; text-align:right; right:5mm; top:20mm; font-size:11px">
                <b>As of {{ date('Y-m-d', strtotime($header->date_from)) }} -
                    {{ date('Y-m-d', strtotime($header->date_to)) }}</b>
            </div>

            <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:20mm;">

                <tr>
                    <th rowspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>
                        CONTRACT NUMBER</th>
                    <th colspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>SL
                    </th>
                    <th colspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>
                        CRM</th>
                    <th colspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>
                        DIFFERENCE</th>
                </tr>
                <tr>
                    <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>LOT / EPI</th>
                    <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>PLAN</th>
                    <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>LOT / EPI</th>
                    <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>PLAN</th>
                    <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>LOT / EPI</th>
                    <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>PLAN</th>
                </tr>

            </table>
        </header>

        <table style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;">

            @foreach ($arrsl as $row)
                @php
                    $contno = $row['contno'];
                    $RunBal = floatval($row['RunBal']) ?? 0;
                    $RunBalTriv = floatval($row['RunBalTriv']) ?? 0;
                    $EndBal = floatval($row['EndBal']) ?? 0;
                    $TrivEndBal = floatval($row['TrivEndBal']) ?? 0;
                    $difflot = floatval($row['difflot']) ?? 0;
                    $diffplan = floatval($row['diffplan']) ?? 0;

                    $rowcounter++;
                @endphp

                {{-- <tr>
                    <td width="80mm" align='left'>{{ $contno }}</td>
                    <td width="30mm" align='right'>{{ number_format($RunBal, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($RunBalTriv, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($EndBal, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($TrivEndBal, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($difflot, 2) }}</td>
                    <td width="30mm" align='right'>{{ number_format($diffplan, 2) }}</td>
                </tr> --}}

                {{-- @if ($rowcounter == 30)
        </table>

        <div style="page-break-after: always; "></div>

        <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:1mm;">
            <tr>
                <th rowspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>
                    CONTRACT NUMBER</th>
                <th colspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>SL
                </th>
                <th colspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>
                    CRM</th>
                <th colspan='2' width='180' height='20' style='text-align: center; ' bgcolor='#C0C0C0'>
                    DIFFERENCE</th>
            </tr>
            <tr>
                <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>LOT / EPI</th>
                <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>PLAN</th>
                <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>LOT / EPI</th>
                <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>PLAN</th>
                <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>LOT / EPI</th>
                <th width='68' height='16' style='text-align: center; ' bgcolor='#C0C0C0'>PLAN</th>
            </tr>

            @php $rowcounter = 1 @endphp
            @endif --}}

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
                <td colspan="7">
                    <p>{{ $parts[1] }}</p>
                </td>
            </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_remarks' => ''])

    </page>
</body>

</html>
