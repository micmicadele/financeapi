<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER</title>

<head>
    {{-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> --}}
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 5mm 20px 36px;
        }

        footer {
            position: fixed;
            bottom: -40px;
            left: 0px;
            right: 0px;
            height: 30px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer_details])
    @php
        // initialize
        $page_count = 0;
        $row_count = 0;
        $rowcounter = 1;

        sort($arrsl);

        $tRunBal = $tRunBalTriv = $tEndBal = $tTrivEndBal = $tdifflot = $tdiffplan = 0;
    @endphp

    {{-- 35 rows --}}

    <table class="w-full border-spacing-none border-collapse text-sm">
        @foreach ($arrsl as $row)
            @php
                $contno = $row['contno'];
                $RunBal = $row['RunBal'];
                $RunBalTriv = $row['RunBalTriv'];
                $EndBal = $row['EndBal'];
                $TrivEndBal = $row['TrivEndBal'];
                $difflot = $row['difflot'];
                $diffplan = $row['diffplan'];

                $tRunBal += (float) $RunBal;
                $tRunBalTriv += (float) $RunBalTriv;
                $tEndBal += (float) $EndBal;
                $tTrivEndBal += (float) $TrivEndBal;
                $tdifflot += (float) $difflot;
                $tdiffplan += (float) $diffplan;
            @endphp

            @if ($row_count == 0 || $page_count == 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main')
                @php
                    $page_count++;
                @endphp
            @endif

            <tr>
                <td class="border" align='left'>{{ $contno }}</td>
                <td class="border" align='right'>{{ number_format($RunBal, 2) }}</td>
                <td class="border" align='right'>{{ number_format($RunBalTriv, 2) }}</td>
                <td class="border" align='right'>{{ number_format($EndBal, 2) }}</td>
                <td class="border" align='right'>{{ number_format($TrivEndBal, 2) }}</td>
                <td class="border" align='right'><b>{{ number_format($difflot, 2) }}</b></td>
                <td class="border" align='right'><b>{{ number_format($diffplan, 2) }}</b></td>
            </tr>
            @php
                $row_count++;
                if ($row_count >= 35) {
                    echo '<tr><td colspan="7"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                }
            @endphp
        @endforeach

        @if ($row_count == 0 || $page_count == 0)
            @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main')
            @php
                $page_count++;
            @endphp
        @endif

        <tr>
            <td class="border-bottom font-bold" align='right'>TOTAL</td>
            <td class="border-bottom" align='right'>{{ number_format($tRunBal, 2) }}</td>
            <td class="border-bottom" align='right'>{{ number_format($tRunBalTriv, 2) }}</td>
            <td class="border-bottom" align='right'>{{ number_format($tEndBal, 2) }}</td>
            <td class="border-bottom" align='right'>{{ number_format($tTrivEndBal, 2) }}</td>
            <td class="border-bottom" align='right'><b>{{ number_format($tdifflot, 2) }}</b></td>
            <td class="border-bottom" align='right'><b>{{ number_format($tdiffplan, 2) }}</b></td>
        </tr>

        @php
            $row_count++;
        @endphp
        @if ($row_count >= 35)
            <tr>
                <td colspan="7">
                    <div class="page_break"></div>
                </td>
            </tr>
            @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main')
            @php
                $row_count = 0;
            @endphp
        @endif
    </table>

    {{-- 13 --}}
    {{-- <table class="w-full border-collapse text-sm">
        @php
            $parts = explode(':', $crjchk);
            $part_length = count(explode(',', $parts[1]));
            $row_count += $part_length / 13 + 1;
        @endphp
        @if ($row_count >= 35)
            <tr>
                <td colspan="7">
                    <div class="page_break"></div>
                </td>
            </tr>
            @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main')
        @endif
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
    </table> --}}


    {{-- <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main', [
            'header' => $header,
        ])

        <table cellspacing='0' cellpadding='0'
            style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:20mm; color:#222; border-collapse: collapse;"
            border='1'>

            <tr>
                <th rowspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">
                    CONTRACT NUMBER</th>
                <th colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">SL
                </th>
                <th colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">CRM
                </th>
                <th colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">
                    DIFFERENCE</th>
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
                        $contno = $row['contno'];
                        $RunBal = $row['RunBal'];
                        $RunBalTriv = $row['RunBalTriv'];
                        $EndBal = $row['EndBal'];
                        $TrivEndBal = $row['TrivEndBal'];
                        $difflot = $row['difflot'];
                        $diffplan = $row['diffplan'];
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

    </page> --}}
</body>

</html>
