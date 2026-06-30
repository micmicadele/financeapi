<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>DVM</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.drsi-header-main')
    @php
    // initialize

    $rowcounter = 0;

    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        <table style="font-size:11px; position:relative;  height:7mm;top:2mm; color:#222;">
            @foreach($body as $drsiData)
            @php
            $rowcounter++;
            @endphp
            <tr>
                <td width='33mm' style="text-align: center;">{{Carbon::parse($drsiData['transdate'])->format('m/d/Y')}}
                </td>
                <td width='33mm' style="text-align: left;">{{$drsiData['referencedoc']}}</td>
                <td width='33mm' style="text-align: left;">{{$drsiData['referencenum']}}</td>
                <td width='85mm'>{{$drsiData['supplier']}}</td>
                <td width='85mm'>{{$drsiData['particulars']}}</td>
                <td width='33mm' style="text-align: center;">{{$drsiData['jvnumber']}}</td>
                <td width='33mm' style="text-align: center;">{{$drsiData['dvnumber']}}</td>
            </tr>
            @endforeach

        </table>


        </div>
    </page>

</body>

</html>
