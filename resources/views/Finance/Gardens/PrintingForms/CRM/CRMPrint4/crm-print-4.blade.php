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

    {{-- 28 rows --}}

    <table class="w-full border-spacing-none border-collapse text-sm">
        @if (count($arrsl) > 0)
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
                    <td class="border pa-xs" align='left'>{{ $contno }}</td>
                    <td class="border pa-xs" align='right'>{{ number_format($RunBal, 2) }}</td>
                    <td class="border pa-xs" align='right'>{{ number_format($RunBalTriv, 2) }}</td>
                    <td class="border pa-xs" align='right'>{{ number_format($EndBal, 2) }}</td>
                    <td class="border pa-xs" align='right'>{{ number_format($TrivEndBal, 2) }}</td>
                    <td class="border pa-xs" align='right'><b>{{ number_format($difflot, 2) }}</b></td>
                    <td class="border pa-xs" align='right'><b>{{ number_format($diffplan, 2) }}</b></td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 28) {
                        echo '<tr><td colspan="7"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
            @endforeach
        @endif

        @if ($row_count == 0 || $page_count == 0)
            @include('Finance.Gardens.PrintingForms.CRM.components.crm4-header-main')
            @php
                $page_count++;
            @endphp
        @endif

        <tr>
            <td class="font-bold pa-xs" align='right'>TOTAL: </td>
            <td class="border-bottom pa-xs" align='right'>{{ number_format($tRunBal, 2) }}</td>
            <td class="border-bottom pa-xs" align='right'>{{ number_format($tRunBalTriv, 2) }}</td>
            <td class="border-bottom pa-xs" align='right'>{{ number_format($tEndBal, 2) }}</td>
            <td class="border-bottom pa-xs" align='right'>{{ number_format($tTrivEndBal, 2) }}</td>
            <td class="border-bottom pa-xs" align='right'><b>{{ number_format($tdifflot, 2) }}</b></td>
            <td class="border-bottom pa-xs" align='right'><b>{{ number_format($tdiffplan, 2) }}</b></td>
        </tr>

        @php
            $row_count++;
        @endphp
        @if ($row_count >= 28)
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


        @if (count($comparison) > 0)
            <tr>
                <td colspan="7" class="text-sm pa-xs">You may also review the following contract number(s) that are
                    not
                    included in CRM but have a record from the CRJ source:
                </td>
            </tr>

            @foreach ($comparison as $index => $compare)
                @php
                    if ($index % 12 == 0) {
                        $row_count++;
                        echo '<tr><td colspan="7" class="text-sm pa-xs">';
                    }
                    echo $compare->contractnumber;
                    if ($index > 0 && $index != count($comparison) - 1) {
                        echo ', ';
                    }
                    if (count($comparison) - 1 == $index) {
                        echo '.';
                    }
                    if ($index % 12 == 11) {
                        echo '</td></tr>';
                    }
                @endphp
                @if ($row_count >= 28)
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
            @endforeach
        @endif
    </table>

</body>

</html>
