<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Daily Collection Report</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.dcr-header-main')
    @php
    // initialize

    $rowcounter = 0;
    $totalCash = 0;
    $totalFull=0;
    $totalInstall=0;
    $totalDownP=0;
    $totalEvat=0;
    $totalCr=0;
    $totalDr=0;
    $sumDr=0;
    $sumCr=0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:-1mm; top:15mm; color:#222;">
            @foreach ($body as $data)
            @php

            $totalCash+= $data['Cash'];
            $totalFull += $data['Full'];
            $totalInstall += $data['Install'];
            $totalDownP+= $data['Downp'];
            $totalEvat += $data['Evat'];
            $totalCr+=$data['nCredit'];
            $totalDr+=$data['nDebit'];

            @endphp
            @if($rowcounter >= 26)
            <tr>
                <td colspan="20">
                    <div style="page-break-after: always;"></div>
                </td>
            </tr>
            @php
            $rowcounter = 1;
            @endphp
            @endif
            <tr>
                <td width='20mm' height='16' style='text-align: center;'>
                    {{ Carbon::parse($data['Date'])->format('M-d-y') }}
                </td>
                <td width='10mm' height='16' style='text-align: center;'>
                    {{ $data['ContractNumber'] }}
                </td>
                <td width='95mm' height='16' style='text-align: left;'>
                    {{ ($data['Buyer']) }}
                </td>
                <td width='17mm' height='16' style='text-align: right;'>
                    {{ $data['ORNum'] }}
                </td>
                <td width='17mm' height='16' style='text-align: right;'>
                    {{ $data['CheckNum'] }}
                </td>
                <td width='15mm' height='16' style='text-align: right;'>
                    {{ $data['Cash'] == 0 ? '--' : number_format($data['Cash'],2) }}
                </td>

                <td width='15mm' height='16' style='text-align: right;'>
                    {{ $data['Full']  == 0 ? '--' : number_format($data['Full'],2)}}
                </td>

                <td width='22mm' height='16' style='text-align: right;'>
                    {{ ($data['Install']) == 0 ? '--' :number_format( $data['Install'],2) }}
                </td>

                <td width='22mm' height='16' style='text-align: right;'>
                    {{ ($data['Downp']) ==0 ? '--' :number_format($data['Downp'],2) }}
                </td>

                <td width='15mm' height='16' style='text-align: right;'>
                    {{ ($data['Evat']) == 0? '--' :number_format($data['Evat'],2)}}
                </td>
                <td width='27mm' height='16' style='text-align: right;'>
                    @if(!empty($data['AcctCode']) && count($data['AcctCode']) > 0)
                    @foreach ($data['AcctCode'] as $acc)
                    {{$acc}} <br />

                    @php
                    $rowcounter++;
                    @endphp

                    @endforeach
                    @else
                    @php
                    $rowcounter++;
                    @endphp
                    @endif
                </td>
                <td width='26.5mm' height='16' style='text-align: right;'>
                    @foreach ($data['cDebit'] as $debit)
                    {{$debit != '' ? number_format($debit,2) : '-'}} <br />
                    @endforeach
                </td>

                <td width='26.5mm' height='16' style='text-align: right;'>
                    @foreach ($data['cCredit'] as $credit)
                    {{$credit != '' ? number_format($credit,2) : '-'}} <br />
                    @endforeach
                </td>
            </tr>
            @endforeach
            <tr>

                <td colspan="20">
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan="5" align='right'><b>GRAND TOTAL : </b></td>
                <td width="14mm" align='right'>{{number_format($totalCash,2)}}</td>
                <td width="14mm" align='right'>{{number_format($totalFull,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalInstall,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalDownP,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalEvat,2)}}</td>
                <td width="27mm" align='right'>&nbsp;</td>
                <td width="25mm" align='right'>{{number_format($totalDr,2)}}</td>
                <td width="25mm" align='right'>{{number_format($totalCr,2)}}</td>
            </tr>
        </table>
        </div>

        <table style="font-size:11px; position:relative;  height:7mm;top:15mm; color:#222;" width=50%>
            <tr>
                <th colspan="4" style="text-align: center;background-color: #E3E3E3;">SUMMARY OF DEPOSITORY</th>
            </tr>
            <tr>
                <th width='20mm' style="background:#E3E3E3;"><b>GL CODE</b></th>
                <th width='115mm' style="background:#E3E3E3;"><b>DESCRIPTION</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>DEBIT</b></th>
                <th width='20mm' style="background:#E3E3E3;"><b>CREDIT</b></th>
            </tr>
            @foreach ($summary as $sumAct => $sumData)
            @php
            $sumDr += $sumData['Debit'];
            $sumCr += $sumData['Credit'];
            @endphp
            <tr>
                <td>{{$sumData['GLCode']}}</td>
                <td>{{$sumData['GLName']}}</td>
                <td style="text-align: right;">{{number_format($sumData['Debit'],2)}}</td>
                <td style="text-align: right;">{{number_format($sumData['Credit'],2)}}</td>
            </tr>
            @endforeach
            <tr>
                <td colspan="2" style="text-align: right;">
                    TOTAL:
                </td>
                <td style="text-align: right;">
                    {{number_format($sumDr,2)}}
                </td>
                <td style="text-align: right;">
                    {{number_format($sumCr,2)}}
                </td>
            </tr>
            <tr>
                <td>CASH: </td>
                <td>{{number_format($Amount->Amount,2)}}</td>
            </tr>
            <tr>
                <td>CHECK: </td>
                <td>{{number_format($Amount->ChkAmount,2)}}</td>
            </tr>
            <tr>
                <td>TOTAL: </td>
                <td>{{number_format($Amount->ChkAmount + $Amount->Amount,2)}}</td>
            </tr>
        </table>
    </page>

</body>

</html>
