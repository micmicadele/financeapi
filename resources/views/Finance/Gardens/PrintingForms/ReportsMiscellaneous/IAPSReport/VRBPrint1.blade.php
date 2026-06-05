<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>VRB1</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.vrb1-header-main')
    @php
    // initialize

    $rowcounter = 0;
    $totalVp=0;
    $totalDrVCost=0;
    $totalMktg=0;
    $totalGen= 0;
    $totalPark=0;
    $totalHead=0;
    $totalConfi=0;
    $totalCentral=0;
    $totalProv=0;
    $totalCr=0;
    $totalDr=0;
    use Carbon\Carbon;
    @endphp
    <page>
        <!-- Define header and footer blocks before your content -->
        <table style="font-size:11px; position:relative; width:100%; height:7mm;  top:14mm; color:#222;"
            cellspacing="0 1" cellpadding="0 1">
            @foreach ($body as $data)
            @php

            $totalVp+= $data['vp'];
            $totalDrVCost += $data['drcost'];
            $totalMktg += $data['mkt'];
            $totalGen+= $data['gen'];
            $totalPark += $data['park'];
            $totalHead+=$data['head'];
            $totalConfi+=$data['confi'];
            $totalCentral+=$data['central'];
            $totalProv+=$data['prov'];
            $totalCr+=$data['nCredit'];
            $totalDr+=$data['nDebit'];

            @endphp
            @if($rowcounter >= 28)
            <tr>
                <td colspan="23">
                    <div style="page-break-after: always;"></div>
                </td>
            </tr>
            @php
            $rowcounter = 1;
            @endphp
            @endif
            <tr>
                <td width='8mm' style='text-align: center;'>
                    {{ Carbon::parse($data['Date'])->format('d')  }}
                </td>
                <td width='11mm' style='text-align: center;'>
                    {{ $data['DvNum'] }}
                </td>
                <td width='58mm' style='text-align: left;'>
                    {{ ($data['Payee']) }}
                </td>
                <td width='13mm' style='text-align: center;'>
                    {{ ($data['chkNo']) }}
                </td>
                <td width='17mm' style='text-align: left;'>
                    {{  Carbon::parse($data['chkDate'])->format('m/d/Y') }}
                </td>
                <td width='19mm' style='text-align: right;'>
                    {{ $data['vp'] == 0 ? '' : number_format($data['vp'],2) }}
                </td>
                <td width='18mm' style='text-align: right;'>
                    {{ $data['drcost'] == 0 ? '' : number_format($data['drcost'],2) }}
                </td>
                <td width='18mm' style='text-align: right;'>
                    {{ $data['mkt']  == 0 ? '' : number_format($data['mkt'],2)}}
                </td>
                <td width='18mm' style='text-align: right;'>
                    {{ ($data['gen']) == 0 ? '' : number_format($data['gen'],2) }}
                </td>

                <td width='19mm' style='text-align: right;'>
                    {{ ($data['park']) ==0 ? '' :number_format($data['park'],2) }}
                </td>

                <td width='18mm' style='text-align: right;'>
                    {{ ($data['head']) == 0? '' :number_format($data['head'],2)}}
                </td>

                <td width='18mm' style='text-align: right;'>
                    {{ ($data['confi']) == 0? '' : number_format($data['confi'],2) }}
                </td>

                <td width='18mm' style='text-align: right;'>
                    {{ ($data['central']) == 0 ? '' : number_format($data['central'],2)}}
                </td>

                <td width='18mm' style='text-align: right;'>
                    {{ ($data['prov']) == 0 ? '0.00' : number_format($data['prov'],2)}}
                </td>

                <td width='21mm' style='text-align: left;'>
                    @if(!empty($data['AcctCode']) && count($data['AcctCode']) > 0)
                    @foreach ($data['AcctCode'] as $acc)
                    {{trim($acc)}} <br />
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

                <td width='19.5mm' style='text-align: right;'>
                    @if(!empty($data['cDebit']) && count($data['cDebit']) > 0)
                    @foreach ($data['cDebit'] as $debit)
                    {{$debit > 0 && $debit != '' ? number_format($debit,2) : '--'}} <br />
                    @endforeach
                    @endif
                </td>

                <td width='19.5mm' style='text-align: right;'>
                    @if(!empty($data['cCredit']) && count($data['cCredit']) > 0)
                    @foreach ($data['cCredit'] as $credit)
                    {{$credit > 0 && $credit != '' ? number_format($credit,2) : '--'}} <br />
                    @endforeach
                    @endif
                </td>
            </tr>
            @endforeach
            <tr>
                <td colspan="17">
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan="5" align='right'><b>TOTAL : </b></td>
                <td width='19mm' align='right'>{{number_format($totalVp,2)}}</td>
                <td width='18mm' align='right'>{{number_format($totalDrVCost,2)}}</td>
                <td width='18mm' align='right'>{{number_format($totalMktg,2)}}</td>
                <td width='18mm' align='right'>{{number_format($totalGen,2)}}</td>
                <td width='18mm' align='right'>{{number_format($totalPark,2)}}</td>
                <td width='18mm' align='right'>{{number_format($totalHead,2)}}</td>
                <td width='17mm' align='right'>{{number_format($totalConfi,2)}}</td>
                <td width='17mm' align='right'>{{number_format($totalCentral,2)}}</td>
                <td width='17mm' align='right'>{{number_format($totalProv,2)}}</td>
                <td width='21mm' align='right'>&nbsp;</td>
                <td width='19.5mm' align='right'>{{number_format($totalDr,2)}}</td>
                <td width='19.5mm' align='right'>{{number_format($totalCr,2)}}</td>
            </tr>

            <tr>
                @php
                $totalDebits = $totalDrVCost + $totalMktg + $totalGen + $totalPark + $totalHead + $totalConfi
                + $totalCentral + $totalProv + $totalDr;
                $totalCredits = $totalVp + $totalCr;
                @endphp
                <td colspan="5" align='right'><b>TOTAL DEBITS : </b></td>
                <td width='19mm' align='right'>{{number_format($totalDebits,2)}}</td>
            </tr>
            <tr>
                <td colspan="5" align='right'><b>TOTAL CREDITS : </b></td>
                <td width='19mm' align='right'>&nbsp;</td>
                <td width='19mm' align='right'>{{number_format($totalCredits,2)}}</td>
            </tr>
        </table>
        </div>
    </page>

</body>

</html>
