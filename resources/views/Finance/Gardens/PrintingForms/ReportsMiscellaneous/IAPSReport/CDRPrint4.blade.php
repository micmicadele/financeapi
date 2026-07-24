<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CDRPrint4</title>

<head>
    <!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> -->

    <style>
    /** Define the margins of your page **/
    @page {
        margin: 70px 25px;
    }

    body {
        font-family: 'Poppins', sans-serif;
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
        content: "Page: "counter(page);
    }
    </style>
</head>

<body>
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details'
    => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.cdr3-header-main')
    @php
    // initialize

    $rowcounter = 0;
    $allDatacounter = 0;
    $overAllTotal =0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->

        <table style="font-size:11px; position:relative;  height:7mm;top:10mm; color:#222;" cellpadding="0 1"
            cellspacing="0 1">

            @foreach ($body as $bank => $data)
            @php
            $totalChkAmount = 0;
            $allDatacounter++;
            @endphp

            <tr>
                <td width='121.5mm' colspan="6" style='text-align: right;'>
                    <b><u>{{$bank}}</u></b>
                </td>
            </tr>
            @foreach($data as $check)
            @php
            $rowcounter++;
            $totalChkAmount+=$check['CheckAmt'];
            @endphp
            <tr>
                <td width='20mm' style='text-align: left;'>
                    {{ Carbon::parse($check['Date'])->format('d-M-Y')}}
                </td>
                <td width='115.5mm' style='text-align: left;'>
                    {{$check['Payee']  }}
                </td>
                <td width='20.5mm' style='text-align: center;'>
                    {{$check['DV']}}
                </td>
                <td width='20.5mm' style='text-align: right;'>
                    {{$check['CK']}}
                </td>
                <td width='20.5mm' style='text-align: right;'>
                    {{number_format($check['CheckAmt'],2)}}
                </td>
            </tr>
            @if($rowcounter == count($data))

            <tr>
                <td colspan="4" style="text-align: right;">
                    <b>
                        TOTAL
                    </b>
                </td>
                <td style="text-align: right;">
                    <b>
                        {{number_format($totalChkAmount, 2)}}
                    </b>
                </td>
            </tr>
            @if($allDatacounter < count($body)) <tr>
                <td colspan="5">
                    <div style="page-break-after: always;"></div>
                </td>
                </tr>
                @endif
                @php
                $rowcounter = 0;
                @endphp

                @endif

                @endforeach
                @endforeach
        </table>

    </page>

</body>

</html>
