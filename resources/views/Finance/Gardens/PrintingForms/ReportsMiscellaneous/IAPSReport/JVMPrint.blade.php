<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>JVM</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.jvm-header-main')
    @php
    // initialize

    $rowcounter = 0;
    $totalChkAmount = 0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        <table style="font-size:11px; position:relative;  height:7mm;top:6mm; color:#222;">
            @foreach($body as $jvData)
            <tr>
                <td width='33mm' style="text-align: center;">
                    {{Carbon::parse($jvData['JvDate'])->format('m/d/Y')}}
                </td>
                <td width='33mm' style="text-align: center;">
                    {{$jvData['JvNum']}}
                </td>
                <td width='100mm'>
                    {{$jvData['Particulars']}}
                </td>
                <td width='33mm' style="text-align: center;">
                    {{Carbon::parse($jvData['BookDate'])->format('m/d/Y')}}
                </td>
            </tr>
            @endforeach
        </table>
        </div>
    </page>

</body>

</html>
