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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSMisc.components.itp-header-main')

    @php
    // initialize

    $rowcounter = 0;
    $overAllTotal =0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->

        <table style="font-size:11px; position:relative;  height:7mm;top:5mm; color:#222;" >
            @foreach($body as $itpData)
                <tr>
                    <td style="text-align: center;" width='8mm'>
                        {{$itpData['seq_no']}}
                    </td>
                      <td style="text-align: center;" width='11mm'>
                        {{Carbon::parse($itpData['dvdate'])->format('m-d')}}
                    </td>
                    <td style="text-align: left;" width='11mm'>
                        {{ltrim($itpData['dvnumber'], '0')}}
                    </td>
                    <td style="text-align: left;" width='34mm'>
                        {{$itpData['refdoc']}}
                    </td>
                     <td style="text-align: left;" width='10mm'>
                        {{$itpData['brcode']}}
                    </td>
                    <td style="text-align: left;" width='28mm'>
                        {{$itpData['tin']}}
                    </td>
                    <td style="text-align: left;" width='60mm'>
                        {{$itpData['registered_name']}}
                    </td>
                     <td style="text-align: left;" width='30mm'>
                        {{$itpData['address1']}}
                    </td>
                      <td style="text-align: left;" width='30mm'>
                        {{$itpData['address2']}}
                    </td>
                       <td style="text-align: right;" width='21mm'>
                        {{$itpData['gtservpurchase']}}
                    </td>
                       <td style="text-align: right;" width='21mm'>
                        {{$itpData['gtcappurchase']}}
                    </td>
                     <td style="text-align: right;" width='21mm'>
                        {{$itpData['gtothpurchase']}}
                    </td>
                     <td style="text-align: right;" width='21mm'>
                        {{$itpData['inputamt']}}
                    </td>
                     <td style="text-align: right;" width='21mm'>
                        {{$itpData['intTaxDv']}}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="9" style="text-align:right"><b>TOTAL:</b></td>
                 <td style="text-align:right">{{number_format($TotalServices,2)}}</td>
                 <td style="text-align:right">{{number_format($TotalCapital,2)}}</td>

                 <td style="text-align:right">{{number_format($TotalOtherCap,2)}}</td>

                 <td style="text-align:right">{{number_format($TotalInputTax,2)}}</td>
                 <td style="text-align:right">{{number_format($TotalInputDv,2)}}</td>


            </tr>
        </table>
    </page>




</body>

</html>
