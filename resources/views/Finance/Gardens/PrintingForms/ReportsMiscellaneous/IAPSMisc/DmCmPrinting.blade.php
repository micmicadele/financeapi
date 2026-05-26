<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CDRPrint2</title>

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
    @include('Finance.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSMisc.components.dmcm-header-main')

    @php
    // initialize

    $rowcounter = 0;
    $overAllTotal =0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->

        <table style="font-size:11px; position:relative;  height:7mm;top:23mm; color:#222;">
            @foreach($body as $dmcmData)
            <tr>
                <td width='15mm' style="text-align: center;">
                    {{ Carbon::parse($dmcmData['transdate'])->format('Y-m-d')}}
                </td>
                <td width='15mm' style="text-align: center;">
                    {{ $dmcmData['dmcm_no']}}
                </td>
                <td width='59mm'>
                    {{ $dmcmData['name']}}
                </td>
                <td width='15mm' style="text-align: center;">
                    {{ $dmcmData['memotype']}}
                </td>
                <td width='15mm'>
                    {{ $dmcmData['reference']}}
                </td>
                <td width='59mm'>
                    {{ $dmcmData['remarks']}}
                </td>
                <td width='15mm' style="text-align: center;">
                    {{ $dmcmData['sd']}}
                </td>
                <td width='15mm' style="text-align: center;">
                    {{ $dmcmData['advnumber']}}
                </td>
                <td width='59mm'>
                    {{ $dmcmData['particulars']}}
                </td>
                <td width='15mm'>
                    {{ Carbon::parse($dmcmData['firstduedate'])->format('Y-m-d')}}
                </td>
                <td width='15mm' style="text-align: right;">
                    {{ number_format($dmcmData['amt'],2)}}
                </td>
                <td width='15mm' style="text-align: right;">
                    {{ number_format($dmcmData['monthly_due'],2)}}
                </td>
                <td width='15mm' style="text-align: right;">
                    {{ number_format($dmcmData['memo_bal'],2)}}
                </td>
            </tr>
            @endforeach
        </table>
    </page>




</body>

</html>