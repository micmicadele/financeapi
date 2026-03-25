<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PCV</title>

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
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.pcv-header-main')
    @php
        // initialize

                $rowcounter = 0;
                $totalVP=0;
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
    <page >
        <!-- Define header and footer blocks before your content -->
    <table style="font-size:11px; position:relative; width:100%; height:7mm; left:-1mm; top:11mm; color:#222;"  >
       @foreach ($body as $data)
        @php

                $totalVP+= $data['VP'];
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
                 <td width='10mm' height='16' style='text-align: center;'>
                          {{ Carbon::parse($data['Date'])->format('d') }}
                     </td>
                      <td width='10mm' height='16' style='text-align: center;'>
                          {{ $data['PCVNum'] }}
                     </td>
                     <td width='90mm' height='16' style='text-align: left;'>
                          {{ ($data['Payee']) }}
                     </td>
                    <td width='14mm' height='16' style='text-align: right;'>
                          {{ $data['VP'] == 0 ? '--' : number_format($data['VP'],2) }}
                    </td>
                      <td width='14mm' height='16' style='text-align: right;'>
                          {{ $data['drcost'] == 0 ? '--' : number_format($data['drcost'],2) }}
                    </td>

                     <td width='15mm' height='16' style='text-align: right;'>
                          {{ $data['mkt']  == 0 ? '--' : number_format($data['mkt'],2)}}
                    </td>

                     <td width='15mm' height='16' style='text-align: right;'>
                          {{ ($data['gen']) == 0 ? '--' :number_format( $data['gen'],2) }}
                    </td>

                     <td width='15mm' height='16' style='text-align: right;'>
                          {{ ($data['park']) ==0 ? '--' :number_format($data['park'],2) }}
                    </td>

                     <td width='15mm' height='16' style='text-align: right;'>
                          {{ ($data['head']) == 0? '--' :number_format($data['head'],2)}}
                    </td>

                     <td width='15mm' height='16' style='text-align: right;'>
                          {{ ($data['confi']) == 0? '--' :number_format( $data['confi'],2) }}
                    </td>

                    <td width='14mm' height='16' style='text-align: right;'>
                          {{ ($data['central']) == 0 ? '--' : number_format($data['central'],2)}}
                    </td>

                    <td width='14mm' height='16' style='text-align: right;'>
                          {{ ($data['prov']) == 0 ? '--' : number_format($data['prov'],2) }}
                    </td>
                     <td width='27mm' height='16' style='text-align: right;'>
                       @if(!empty($data['AcctCode']) && count($data['AcctCode']) > 0)
                            @foreach ($data['AcctCode'] as $acc)
                                {{$acc}} <br/>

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
                       <td width='25mm' height='16' style='text-align: right;'>
                        @foreach ($data['cDebit'] as $debit)
                            {{$debit != '' ? number_format($debit,2) : '-'}} <br/>
                        @endforeach
                    </td>

                    <td width='25mm' height='16' style='text-align: right;'>
                        @foreach ($data['cCredit'] as $credit)
                            {{$credit != '' ? number_format($credit,2) : '-'}} <br/>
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
                <td colspan="3" align='right'><b>TOTAL : </b></td>
                <td width="14mm" align='right'>{{number_format($totalVP,2)}}</td>
                <td width="14mm" align='right'>{{number_format($totalDrVCost,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalMktg,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalGen,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalPark,2)}}</td>
               <td width="15mm" align='right'>{{number_format($totalHead,2)}}</td>
                <td width="15mm" align='right'>{{number_format($totalConfi,2)}}</td>
                 <td width="14mm" align='right'>{{number_format($totalCentral,2)}}</td>
                <td width="14mm" align='right'>{{number_format($totalProv,2)}}</td>
              <td width="27mm" align='right'>&nbsp;</td>
                 <td width="25mm" align='right'>{{number_format($totalCr,2)}}</td>
                <td width="25mm" align='right'>{{number_format($totalDr,2)}}</td>
            </tr>
        </table>
       </div>
    </page>

</body>

</html>
