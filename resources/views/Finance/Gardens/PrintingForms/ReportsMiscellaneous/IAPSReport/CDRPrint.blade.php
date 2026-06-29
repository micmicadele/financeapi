<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CDR</title>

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

    @php
    // initialize

    $rowcounter = 0;
    $allDatacounter = 0;
    $overAllTotal =0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.cdr-header-main')

        <table style="font-size:11px; position:relative;  height:7mm;top:9mm; color:#222;" cellpadding="0 1"
            cellspacing="0 1">

            @foreach ($body as $bank => $data)
            @php
            $totalChkAmount = 0;
            $allDatacounter++;
            @endphp

            <tr>
                <td width='121.5mm' colspan="7" height='16' style='text-align: right;'>
                    <b><u>{{ $bank}}</u></b>
                </td>
            </tr>
            @foreach($data as $check)
            @php
            $totalChkAmount+= $check['CheckAmt'];
            $rowcounter++;
            $allDatacounter++;
            @endphp
            <tr>
                <td width='16mm' style='text-align: left;'>
                    {{ Carbon::parse($check['Date'])->format('d-M')}}
                </td>
                <td width='105.5mm' style='text-align: left;'>
                    {{$check['Payee'] }}
                </td>
                <td width='15mm' style='text-align: center;'>
                    {{$check['RFV']}}
                </td>
                <td width='15mm' style='text-align: center;'>
                    {{$check['DV']}}
                </td>
                <td width='12mm' style='text-align: right;'>
                    {{$check['CK']}}
                </td>
                <td width='20mm' style='text-align: right;'>
                    {{number_format($check['CheckAmt'],2)}}
                </td>
                <td width='13mm' style='text-align: center;'>
                    {{$check['CStat']}}
                </td>
            </tr>
            @if(( $allDatacounter % 44) == 0 && $allDatacounter != 0)
        </table>
        <div style="page-break-after: always;"></div>
        @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.cdr-header-main')

        <table style="font-size:11px; position:relative;  height:7mm;top:9mm; color:#222;" cellpadding="0 1"
            cellspacing="0 1">
            @endif
            @if($rowcounter == count($data))
            <tr>
                <td style="text-align: right;" colspan="3">
                    &nbsp;
                </td>
                <td style="text-align: right;" colspan="4">
                    <b>
                        <hr width="100" />
                    </b>
                </td>
            </tr>
            <tr>
                <td colspan="6" width='121.5mm' height='16' style='text-align: right;'>
                    {{number_format($totalChkAmount,2) }}
                </td>
                <td width='15mm' height='16' style='text-align: center;'>
                    &nbsp;
                </td>

            </tr>
            @php
            $rowcounter = 0;

            @endphp
            @endif
            @endforeach

            @endforeach
        </table>

        <div style="page-break-after: always;"></div>
        <header>
            <table style="font-size: 11px; border-bottom: solid 1px black; width: 100%;" cellpadding="0 1"
                cellspacing="0 1">
                <td>
                    <div><b>CHECK DISBURSEMENT SUMMARY - {{ $header['branch_name'] }}</b></div>
                    <div style="text-transform: uppercase;font-size:12px"><b>FOR THE MONTH OF {{$header['month']}} </b>
                    </div>
                    <div style="text-transform: uppercase;font-size:12px"><b>PERIOD COVERAGE:
                        </b>{{ $header['period'] }}</div>
                </td>
            </table>
        </header>
        <table style='font-size:10px; color:#222;'>
            <thead>
                <th width='100mm' height='16' rowspan="2"
                    style='text-align: center;padding:0mm;border-right: .01mm solid #000;border-left: .01mm solid #000;border-bottom: .01mm solid #000;'
                    bgcolor='#f2f2f2'>
                    BANK NAME
                </th>
                <th width='30mm' height='16' rowspan="2"
                    style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                    bgcolor='#f2f2f2'>
                    DEBIT
                </th>
                <th width='30mm' height='16' rowspan="2"
                    style='text-align: center;border-right: .01mm solid #000;border-bottom: .01mm solid #000;'
                    bgcolor='#f2f2f2'>
                    CREDIT
                </th>
            </thead>
        </table>
        <table style='font-size:10px;'>
            @foreach($body as $bank => $data)

            @php
            $totalAmt = 0;
            @endphp
            <tr>
                <td width='100mm'>{{$bank}}</td>
                @foreach($data as $chk)
                @php
                $totalAmt+= $chk['CheckAmt'];
                @endphp
                @endforeach

                <td width='30mm' style="text-align: right;">&nbsp;</td>
                <td width='30mm' style="text-align: right;">{{number_format($totalAmt,2)}}</td>
            </tr>
            @php
            $overAllTotal += $totalAmt;
            @endphp
            @endforeach

            <tr>
                <td>VOUCHERS PAYABLE</td>
                <td style="text-align: right;">{{number_format($overAllTotal,2)}}</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>&nbsp;</td>
                <td colspan="2">
                    <hr />
                </td>
            </tr>
            <tr>
                <td>&nbsp;</td>
                <td style="text-align: right;">{{number_format($overAllTotal,2)}}</td>
                <td style="text-align: right;">{{number_format($overAllTotal,2)}}</td>
            </tr>
        </table>
    </page>




</body>

</html>