<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Scheduled Advances 2</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.scadvances-header-main')

    @php
    // initialize

    $rowcounter = 0;
    $allDatacounter = 0;
    $grandCrTotal =0;
    $grandDrTotal =0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        <table style="font-size:11px; position:relative;  height:7mm;top:2mm; color:#222;" width=100%>

            @foreach ($body as $acct => $data)
            @php

            $subCrTotal = 0;
            $subDrTotal = 0;
            @endphp
            <tr>
                <th width='121.5mm' colspan="6" height='16' style='text-align: right;background:#E3E3E3;' colspan="5">
                    <b><u>{{ $acct}}</u></b>
                </th>
            </tr>
            <tr>
                <th width='20mm' style="background:#E3E3E3;"><b>OR NUMBER</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>OR DATE</b></th>
                <th width='115mm' style="background:#E3E3E3;"><b>PARTICULARS</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>DEBIT</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>CREDIT</b></th>
            </tr>
            @foreach ($data as $item)
            @php
            $subCrTotal += $item['credit'];
            $subDrTotal += $item['debit'];
            $grandCrTotal += $item['credit'];
            $grandDrTotal += $item['debit'];
            @endphp
            <tr>
                <td>{{$item['ornumber']}}</td>
                <td>{{Carbon::parse($item['ordate'])->format('d-M Y')}}</td>
                <td>{{$item['particulars']}}</td>
                <td style="text-align: right;">{{$item['debit']== 0 ? "" :number_format($item['debit'],2)}}</td>
                <td style="text-align: right;">{{ $item['credit']== 0 ? "" :number_format($item['credit'],2) }}</td>
            </tr>
            @endforeach
            <tr>
                <td colspan="3">
                </td>
                <td colspan="2">
                    <hr>
                </td>
            </tr>
            <tr style="text-align: right;">
                <td colspan="3">
                    <b>SUB-TOTAL</b>
                </td>
                <td>
                    {{ number_format($subDrTotal,2)}}
                </td>
                <td>
                    {{ number_format($subCrTotal,2)}}
                </td>
            </tr>
            @endforeach
            <tr>
                <td colspan="3">
                </td>
                <td colspan="2">
                    <hr>
                </td>
            </tr>
            <tr style="text-align: right;">
                <td colspan="3">
                    <b>GRAND-TOTAL</b>
                </td>
                <td>
                    {{ number_format($grandDrTotal,2)}}
                </td>
                <td>
                    {{ number_format($grandCrTotal,2)}}
                </td>
            </tr>
        </table>
        <div style="page-break-after: always;"></div>
        <table style="font-size:11px; position:relative;  height:7mm;top:14mm; color:#222;" width=100%>
            <tr>
                <th colspan="4" style="text-align: center;background-color: #E3E3E3;">SUMMARY OF ACCOUNTS</th>
            </tr>
            <tr>
                <th width='20mm' style="background:#E3E3E3;"><b>ACCOUNT CODE</b></th>
                <th width='115mm' style="background:#E3E3E3;"><b>ACCOUNT TITLE</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>DEBIT</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>CREDIT</b></th>
            </tr>
            @foreach ($summary as $sumAct => $sumData)
            <tr>
                <td>{{$sumData['acctcode']}}</td>
                <td>{{$sumData['particulars']}}</td>
                <td style="text-align: right;">{{number_format($sumData['debit'],2)}}</td>
                <td style="text-align: right;">{{number_format($sumData['credit'],2)}}</td>
            </tr>
            @endforeach
            <tr>
                <td colspan="2">
                </td>
                <td colspan="2">
                    <hr>
                </td>
            </tr>
            <tr style="text-align: right;">
                <td colspan="2">
                    <b>GRAND-TOTAL</b>
                </td>
                <td>
                    {{ number_format($grandDrTotal,2)}}
                </td>
                <td>
                    {{ number_format($grandCrTotal,2)}}
                </td>
            </tr>
        </table>
    </page>


</body>

</html>
