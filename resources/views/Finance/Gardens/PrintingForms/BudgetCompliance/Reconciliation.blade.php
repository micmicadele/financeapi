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
    @include('Finance.Gardens.PrintingForms.BudgetCompliance.components.recon-header-main')
    @php
        // initialize
        $totalGross = 0;
        $totalExempt = 0;
        $totalZeroRated = 0;
        $totalTaxable = 0;
        $totalOutputAmt = 0;
        $totalGTaxableSales = 0;
        $rowcounter = 0;
        $allCounter = 0;
        use Carbon\Carbon;
    @endphp
    <page >
        <!-- Define header and footer blocks before your content -->
    <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;" >
            @foreach ($body as $data)
            @php
                $totalRows = count($body);
                $rowcounter++;
                $allCounter++;
                $totalGross += $data['gross_sales'];
                $totalExempt += $data['exempt_sales'];
                $totalZeroRated += $data['zero_rated_sales'];
                $totalTaxable += $data['taxable_sales'];
                $totalOutputAmt += $data['outputamt'];
                $totalGTaxableSales += $data['gtaxablesales'];
            @endphp
            @if($rowcounter >= 27)
            <tr>
                <td colspan="11">
                    <div style="page-break-after: always;"></div>
                </td>
            </tr>
             @php
                    $rowcounter = 1;
                    @endphp
            @endif
            <tr>
                     <td width='15mm' height='16' style='text-align: left;'>
                          {{ Carbon::parse($data['tax_month'])->format('m/d/Y') }}
                     </td>
                     <td width='14mm' height='16' style='text-align: center;'>
                          {{ $data['tin'] }}
                     </td>
                     <td width='70mm' height='16' style='text-align: left;'>
                          {{ $data['registered_name'] }}
                     </td>
                     <td width='20mm' height='16' style='text-align: left;'>
                          {{ $data['customer_name'] }}
                     </td>
                     <td width='18mm' height='16' style='text-align: left;'>
                          {{ $data['address'] }}
                     </td>
                      <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['gross_sales'],2) }}
                     </td>
                      <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['exempt_sales'],2) }}
                     </td>
                      <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['zero_rated_sales'],2) }}
                     </td>
                     <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['taxable_sales'],2) }}
                     </td>
                     <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['outputamt'],2) }}
                     </td>
                     <td width='20mm' height='16' style='text-align: right;'>
                          {{ number_format($data['gtaxablesales'],2) }}
                     </td>
                </tr>
                 @if ($totalRows == $allCounter)
                        @php
                            $rowcounter++;
                        @endphp
                        <tr>
                            <td colspan="6"></td>
                            <td colspan="5">
                                <hr />
                            </td>
                        </tr>
                        @if ($rowcounter >= 27)
                            <tr>
                                <td colspan="11">
                                    <div style="page-break-after: always; "></div>
                                </td>
                            </tr>

                            @php
                                $rowcounter = 1;
                            @endphp
                        @endif
                        <tr>
                            <td align="right" colspan="5"><b><i>TOTAL</i></b></td>
                            <td width='20mm' align="right">{{ number_format($totalGross,2) }} </td>
                            <td width='20mm' align="right"> {{ number_format($totalExempt,2) }}</td>
                            <td width='20mm' align="right">{{ number_format($totalZeroRated,2) }}</td>
                            <td width='20mm' align="right">{{ number_format($totalTaxable,2) }}</td>
                            <td width='20mm' align="right">{{ number_format($totalOutputAmt,2) }}</td>
                            <td width='20mm' align="right">{{ number_format($totalGTaxableSales,2) }}</td>
                        </tr>
                @endif
            @if ($rowcounter >= 27)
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
