<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>RFV</title>

<head>
     <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
               margin: 20px 25px 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
          body {
            font-family: Arial, sans-serif;
            margin: 10px;
            padding: 0;
            margin-bottom: 10mm;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
        .rfv-head tr {

            border: none;
        }

        .bordered th, .bordered td {
        border: 1px solid black;
        padding: 1px;
        text-align: center;
        }

        td {
            word-wrap: break-word;
            /* Ensures words wrap inside the cell */
            word-break: break-word;
            /* Prevents words from breaking outside the cell */
            white-space: normal;
            /* Allows text to wrap onto the next line */
        }
    </style>
</head>
<body>
    <div backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <div style="position:absolute, width:260mm; height: 7mm; left:0mm; top: 5mm;">
            @include('Finance.components.page-footer', [
                'footer_details' => [
                    'print_name' => 'Revolving Fund Voucher',
                    'covered_period' => 'RFV # ' . trim($header->rfv_number),
                    'draft' => false,
                ],
            ])
           <table style="font-size:12px; position: relative; width:100%; height: 7mm; color:#222; top: 1mm;">
               <thead>
                 <tr>
                    <td colspan="6">
                         <table style="font-size: 14px; width: 100%;">
                            <td>
                                <div style="font-weight: bold; text-transform: uppercase;">REVOLVING
                                FUND VOUCHER</div>
                                <div style="text-transform: uppercase;">
                                {{ trim($header->branch_location) }}
                                </div>
                                <div>
                                    <b> NO. {{ trim($header->rfv_number) }}</b>
                                </div>
                            </td>
                        </table>
                    </td>
                </tr>
                @foreach ($body as $rfv_head)
                    <tr class="rfv-head">
                        <td align="left" width="35mm">Pay To</td>
                        <td width="115mm" > : {{  $rfv_head['payee'] }}</td>
                        <td width="18mm" align="left">No.</td>
                        <td width="35mm" align="left"> : {{ $rfv_head['rfvnum'] }}</td>
                    </tr>
                      <tr class="rfv-head">
                        <td align="left" >Amount in words</td>
                    <td align="left" > : {{ ($rfv_head['amountStr']) }}</td>

                        <td align="left" >Date</td>
                        <td align="left" > : {{ $rfv_head['rfvdate'] }}</td>
                    </tr>
                      <tr class="rfv-head">
                        <td align="left" >In Payment for</td>
                        <td > : {{  $rfv_head['remarks'] }}</td>
                        <td align="left" >Amount</td>
                        <td align="left" > : {{ number_format($rfv_head['rfvamount']) }}</td>
                    </tr>
                @endforeach

               </thead>
                @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rfv-table-header');
                <tbody>
                    @foreach ($body as $row)

                        <table>
                            <tr style="font-size: 11px;">

                            </tr>
                        </table>
                    @endforeach
                </tbody>

            </table>
        </div>
    </div>
</body>

</html>
