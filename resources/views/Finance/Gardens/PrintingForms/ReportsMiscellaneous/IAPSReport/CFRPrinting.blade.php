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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.page-footer', ['footer_details'
    => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.cfr-header-main')

    @php
    // initialize

    $rowcounter = 0;
    $grandTotalCr=0;
    $grandTotalDr=0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->

        <table style="font-size:11px; position:relative;  height:7mm;top:14mm; color:#222; width: 100%;">
            @foreach($body as $main => $sub)
            @php
            $totalSubDr= 0;
            $totalSubCr = 0;
            $totalMainDr=0;
            $totalMainCr=0;


            @endphp
            <tr>
                <td colspan="4" style="background:#E3E3E3;text-align: left;"><b>MAIN ACCOUNT: {{substr($main, 0, 2)}}X
                        XXX </b></td>
            </tr>
            <tr>
                <td colspan="4" style="background:#E3E3E3;text-align: center;"><b>SUB-ACCOUNT: {{substr($main, 0, 3)}}
                        XXX</b>
                </td>
            </tr>
            @foreach($sub as $acctTitle => $actData)
            @php
            $subCrTotal =0;
            $subDrTotal =0;
            @endphp
            <tr>
                <td colspan="4" style="background:#E3E3E3;text-align: right;"><b>{{$acctTitle}} </b> </td>
            </tr>
            <tr>
                <th style="background:#E3E3E3;"> DV NUMBER </th>
                <th style="background:#E3E3E3;"> DV DATE </th>
                <th style="background:#E3E3E3;"> DEBIT </th>
                <th style="background:#E3E3E3;"> CREDIT </th>
            </tr>
            @foreach($actData as $acctData)
            @php
            $subCrTotal +=$acctData['Credit'];
            $subDrTotal +=$acctData['Debit'];
            @endphp
            <tr>
                <td style="text-align: left;"> {{$acctData['DvNumber']}} </td>
                <td style="text-align: center;">{{Carbon::parse($acctData['DvDate'])->format('d-M-Y')}} </td>
                <td style="text-align: right;"> {{$acctData['Debit'] == 0 ? "" : number_format($acctData['Debit'],2)}}
                </td>
                <td style="text-align: right;"> {{$acctData['Credit'] == 0 ? "" : number_format($acctData['Credit'],2)}}
                </td>
            </tr>
            @endforeach

            <tr>
                @php
                preg_match('/\[(.*?)\]/', $acctTitle, $matches);
                $justCode = $matches[0]
                @endphp
                <td style="text-align: right;background:#E3E3E3;" colspan="2"> <b>SUB-TOTAL {{$justCode}}</b></td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$subDrTotal== 0 ? "" : number_format($subDrTotal,2)}}</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$subCrTotal == 0 ? "" : number_format($subCrTotal,2)}}</b>
                </td>
            </tr>
            <tr>
                <td style="color: transparent;">
                    BREAKER
                </td>
            </tr>
            @php
            $totalSubDr += $subDrTotal;
            $totalSubCr += $subCrTotal;
            $totalMainDr += $subDrTotal;
            $totalMainCr += $subCrTotal;
            @endphp
            @endforeach
            @php
            $grandTotalCr+=$totalMainCr;
            $grandTotalDr+=$totalMainDr;
            @endphp
            <tr>

                <td style="text-align: right;background:#E3E3E3;" colspan="2"> <b>TOTAL [SUB-ACCOUNT
                        {{substr($main, 0, 3)}}
                        XXX ]</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$totalSubDr== 0 ? "" : number_format($totalSubDr,2)}}</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$totalSubCr == 0 ? "" : number_format($totalSubCr,2)}}</b>
                </td>
            </tr>
            <tr>

                <td style="text-align: right;background:#E3E3E3;" colspan="2"> <b>TOTAL [MAIN-ACCOUNT
                        {{substr($main, 0, 2)}}X
                        XXX ]</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$totalSubDr== 0 ? "" : number_format($totalSubDr,2)}}</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$totalSubCr == 0 ? "" : number_format($totalSubCr,2)}}</b>
                </td>
            </tr>
            <tr>
                <td style="color: transparent;">
                    BREAKER
                </td>
            </tr>
            @endforeach


            <!-- OLD ACCOUNTS -->
            @if(count($old_account)> 0)
            @foreach($old_account as $oldDTitle => $oldData)
            @php
            $subCrTotal =0;
            $subDrTotal =0;
            @endphp
            <tr>
                <td colspan="4" style="background:#E3E3E3;text-align: center;"><b>OLD ACCOUNT</b></td>
            </tr>
            <tr>
                <td colspan="4" style="background:#E3E3E3;text-align: right;"><b>{{$oldDTitle}} </b> </td>
            </tr>


            @foreach($oldData as $oldAcct)
            @php
            $subCrTotal +=$acctData['Credit'];
            $subDrTotal +=$acctData['Debit'];
            @endphp
            <tr>
                <td style="text-align: left;"> {{$oldAcct['DvNumber']}} </td>
                <td style="text-align: center;">{{Carbon::parse($oldAcct['DvDate'])->format('d-M-Y')}} </td>
                <td style="text-align: right;"> {{$oldAcct['Debit'] == 0 ? "" : number_format($oldAcct['Debit'],2)}}
                </td>
                <td style="text-align: right;"> {{$oldAcct['Credit'] == 0 ? "" : number_format($oldAcct['Credit'],2)}}
                </td>
            </tr>
            @endforeach
            @php
            $grandTotalCr+=$totalMainCr;
            $grandTotalDr+=$totalMainDr;
            @endphp
            <tr>
                @php
                preg_match('/\[(.*?)\]/', $acctTitle, $matches);
                $justCode = $matches[0]
                @endphp
                <td style="text-align: right;background:#E3E3E3;" colspan="2"> <b>SUB-TOTAL {{$justCode}}</b></td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$subDrTotal== 0 ? "" : number_format($subDrTotal,2)}}</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$subCrTotal == 0 ? "" : number_format($subCrTotal,2)}}</b>
                </td>
            </tr>
            <tr>
                <td style="color: transparent;">
                    BREAKER
                </td>
            </tr>
            @endforeach

            @endif
            <!-- OLD ACCOUNTS -->
            <tr>

                <td style="text-align: right;background:#E3E3E3;" colspan="2"> <b>GRAND TOTAL </b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$grandTotalDr== 0 ? "" : number_format($grandTotalDr,2)}}</b>
                </td>
                <td style="text-align: right;background:#E3E3E3;">
                    <b>{{$grandTotalCr == 0 ? "" : number_format($grandTotalCr,2)}}</b>
                </td>
            </tr>
        </table>

        <div style="page-break-after: always;"></div>
        <table style="font-size:11px; position:relative;  height:7mm;top:14mm; color:#222; width: 100%;">
            @php
            $tCr = 0;
            $tDr = 0;
            @endphp
            <tr>
                <td colspan="4" style="background:#E3E3E3;text-align: center;"><b>SUMMARY</b></td>
            </tr>
            <tr>
                <th style="background:#E3E3E3;"> ACCOUNT CODE </th>
                <th style="background:#E3E3E3;"> ACCOUNT TITLE </th>
                <th style="background:#E3E3E3;"> DEBIT </th>
                <th style="background:#E3E3E3;"> CREDIT </th>
            </tr>
            @foreach($summary as $sumTitle => $sumData)
            @php
            $tCr += $sumData["Credit"];
            $tDr += $sumData["Debit"];
            @endphp
            <tr>
                <td> {{$sumData["AcctCode"]}} </td>
                <td> {{$sumData["AcctTitle"]}} </td>
                <td style="text-align: right;"> {{$sumData["Debit"] == 0 ? "" : number_format($sumData["Debit"],2)}}
                </td>
                <td style="text-align: right;"> {{$sumData["Credit"]==0 ? "" : number_format($sumData["Credit"],2)}}
                </td>
            </tr>
            @endforeach
            <tr>
                <td colspan="2" style="text-align: right;"> <b>&nbsp;</b></td>
                <td style="text-align: right;"><b>------------------</b></td>
                <td style="text-align: right;"><b>------------------</b></td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: right;"> <b>TOTAL: </b></td>
                <td style="text-align: right;"><b>{{$tDr == 0 ? "" : number_format($tDr)}}</b></td>
                <td style="text-align: right;"><b>{{$tCr==0 ? "" : number_format($tCr)}}</b></td>
            </tr>
        </table>
    </page>




</body>

</html>