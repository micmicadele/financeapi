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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSMisc.components.wtp-header-main')

    @php
    // initialize

    $rowcounter = 0;
    $overAllTotal =0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->

        <table style="font-size:11px; position:relative;  top:1mm; color:#222;" >
            @foreach($body as $itpData)
                <tr>
                    <td style="text-align: center;" width='10mm'>
                        {{$itpData['Seq']}}
                    </td>

                     <td style="text-align: left;" width='10mm'>
                        {{$itpData['ContNo']}}
                    </td>
                    <td style="text-align: left;" width='10mm'>
                        {{ltrim($itpData['DvNo'],'0')}}
                    </td>
                     <td style="text-align: left;" width='15mm'>
                        {{preg_replace('/^(D#)0+/', '$1', $itpData['RefDoc'])}}
                    </td>

                    <td style="text-align: left;" width='10mm'>
                        {{$itpData['Br']}}
                    </td>

                     <td style="text-align: left;" width='23mm'>
                        {{$itpData['Tin']}}
                    </td>

                    <td style="text-align: left;" width='74mm'>
                        {{$itpData['RegName']}}
                    </td>

                     <td style="text-align: left;" width='38.5mm'>
                        {{$itpData['Add1']}}
                    </td>

                      <td style="text-align: left;" width='38.5mm'>
                        {{$itpData['Add2']}}
                    </td>

                       <td style="text-align: right;" width='25mm'>
                        {{$itpData['Gross']}}
                    </td>

                       <td style="text-align: center;" width='25mm'>
                        {{$itpData['TaxCode']}}
                    </td>

                     <td style="text-align: right;" width='25mm'>
                        {{$itpData['TaxRate']}}
                    </td>
                     <td style="text-align: right;" width='25mm'>
                        {{$itpData['TaxAmount']}}
                    </td>

                </tr>
            @endforeach
<tr>
    <td colspan="9" style="text-align: right;"><b>TOTAL:</b></td>


    <td style="text-align: right;"><b>{{number_format($TotalGross,2)}}</b></td>
    <td style="text-align: right;"><b></b></td>
    <td style="text-align: right;"><b></b></td>
    <td style="text-align: right;"><b>{{number_format($TotalWtax,2)}}</b></td>

</tr>
        </table>
    </page>




</body>

</html>
