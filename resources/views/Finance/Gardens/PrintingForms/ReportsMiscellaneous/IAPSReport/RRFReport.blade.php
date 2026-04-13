<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>RRFReport</title>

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
    @include('Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.components.rrf-header-main')
    @php
        // initialize

        $rowcounter = 0;

        use Carbon\Carbon;
    @endphp
    <page >
        <!-- Define header and footer blocks before your content -->
    <table style="font-size:11px; position:relative;  height:7mm;top:4mm; color:#222;" >
       @foreach ($body as $data)
        @php

                $rowcounter++;
            @endphp
             @if($rowcounter >= 35)
            <tr>
                <td colspan="8">
                    <div style="page-break-after: always;"></div>
                </td>
            </tr>
             @php
                    $rowcounter = 1;
                    @endphp
            @endif
            <tr>
                 <td width='17mm' height='16' style='text-align: center;'>
                          {{ $data['RrfNum'] }}
                     </td>
                       <td width='20mm' height='16' style='text-align: center;'>
                          {{ $data['RrfDate'] == '' ? '' : Carbon::parse($data['RrfDate'])->format('Y-m-d')  }}
                     </td>
                    <td width='160mm' height='16' style='text-align: left;'>
                          {{   $data['Particular']  }}
                     </td>
                      <td width='20mm' height='16' style='text-align: center;'>
                          {{   $data['RfvNum']  }}
                     </td>
                    <td width='17mm' height='16' style='text-align: right;'>
                          {{   Carbon::parse($data['RfvDate'])->format('Y-m-d')   }}
                     </td>
                      <td width='15mm' height='16' style='text-align: right;'>
                          {{ number_format($data['RfvAmount'],2)   }}
                     </td>
                    <td width='70mm' height='16' style='text-align: left;'>
                       @if(!empty($data['CvNum']))
                            @foreach ($data['CvNum'] as $cvn)
                                {{$cvn}} <br/>
                                @if(count($data['CvNum']) > 1)
                                    @php
                                        $rowcounter++;
                                    @endphp
                                @endif
                            @endforeach
                       @else
                            @php
                                $rowcounter++;
                            @endphp
                        @endif
                     </td>
                    <td width='5mm' height='16' style='text-align: left;'>
                          {{ trim($data['JvNum'])   }}
                     </td>
            </tr>
          @endforeach
        </table>
       </div>
    </page>

</body>

</html>
