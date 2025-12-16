<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>RECONCILIATION OF LISTING</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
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
    @include('Finance.Gardens.PrintingForms.BudgetCompliance.components.schedule-header-main')
    @php
        // initialize
        $totalGross = 0;
        $totalDisc = 0;
        $totalNet = 0;
        $rowcounter = 0;
        $allCounter = 0;
        use Carbon\Carbon;
    @endphp
    <page >
        <!-- Define header and footer blocks before your content -->
    <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:10mm; color:#222;">
            @foreach ($body as $data)
            @php
                $totalRows = count($body);
                $rowcounter++;
                $allCounter++;
                $totalGross += $data['grosssale'];
                $totalDisc += $data['scdiscount'];
                $totalNet += $data['netsale'];
            @endphp
            @if($rowcounter >= 40)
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
                     <td width='35mm' height='16' style='text-align: left;'>
                          {{ Carbon::parse($data['ordate'])->format('m/d/Y') }} -- {{ $rowcounter}}
                     </td>
                     <td width='50mm' height='16' style='text-align: left;'>
                          {{ $data['refname'] }}
                     </td>
                     <td width='35mm' height='16' style='text-align: left;'>
                          {{ $data['osca'] }}
                     </td>
                     <td width='17mm' height='16' style='text-align: left;'>
                          {{ $data['ornumber'] }}
                     </td>
                      <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['grosssale'],2) }}
                     </td>
                      <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['scdiscount'],2) }}
                     </td>
                      <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['netsale'],2) }}
                     </td>
                </tr>
                 @if ($totalRows == $allCounter)
                        @php
                            $rowcounter++;
                        @endphp
                        <tr>
                            <td colspan="4"></td>
                            <td colspan="3">
                                <hr />
                            </td>
                        </tr>
                        @if ($rowcounter >= 40)
                            <tr>
                                <td colspan="7">
                                    <div style="page-break-after: always; "></div>
                                </td>
                            </tr>

                            @php
                                $rowcounter = 1;
                            @endphp
                        @endif
                        <tr>
                            <td align="right" colspan="4"><b><i>TOTAL</i></b></td>
                            <td width='21mm' align="right"><b>{{ number_format($totalGross,2) }} </b></td>
                            <td width='21mm' align="right"><b> {{ number_format($totalDisc,2) }}</b></td>
                            <td width='21mm' align="right"><b>{{ number_format($totalNet,2) }}</b></td>
                        </tr>
                @endif
            @if ($rowcounter >= 40)
                        <tr>
                            <td colspan="8">
                                <div style="page-break-after: always; "></div>
                            </td>
                        </tr>

                        @php
                            $rowcounter = 1;
                        @endphp
            @endif
            @endforeach

        </table>
       </div>
    </page>

</body>

</html>
