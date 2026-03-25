<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>RFVCD</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.rfvcd-header-main')
    @php
        // initialize

        $rowcounter = 0;
        $totalChkAmount = 0;
        use Carbon\Carbon;
    @endphp
    <page >
        <!-- Define header and footer blocks before your content -->
    <table style="font-size:11px; position:relative;  height:7mm;top:4mm; color:#222;" >
         <tr>
            <td width='121.5mm' colspan="6" height='16' style='text-align: right;'>
                   <b><u>{{ $bank }}</u></b>
            </td>
        </tr>
        @foreach ($body as $data)
        <tr>

            @php
                $totalChkAmount+= $data['ChkAmount'];
            @endphp
            @if($rowcounter >= 38)
              <tr>
                <td colspan="6">
                    <div style="page-break-after: always;"></div>
                </td>
              </tr>
              @php
                    $rowcounter = 1;
              @endphp
            @endif
            <tr>
                <td width='16mm' height='16' style='text-align: left;'>
                        {{ Carbon::parse($data['ChkDate'])->format('d-M')}}
                </td>
                <td width='121.5mm' height='16' style='text-align: left;'>
                          {{$data['Payee'] .'--'. $rowcounter}}
                </td>
                <td width='15mm' height='16' style='text-align: center;'>
                          {{$data['RFVNum']}}
                </td>
                <td width='12mm' height='16' style='text-align: right;'>
                          {{$data['ChkNum']}}
                </td>
                <td width='15mm' height='16' style='text-align: right;'>
                          {{number_format($data['ChkAmount'],2)}}
                </td>
                 <td width='12mm' height='16' style='text-align: center;'>
                          {{$data['CStat']}}
                </td>
            </tr>
        </tr>
        @php
           $rowcounter++;
        @endphp
        @endforeach
         <tr>

                <td colspan="23">
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan="4" align='right'><b>TOTAL : </b></td>
                <td width="14mm" align='right'>{{number_format($totalChkAmount,2)}}</td>

            </tr>
        </table>
       </div>
    </page>

</body>

</html>
