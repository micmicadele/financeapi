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

        .bordered th,
        .bordered td {
            border: 1px solid black;
            padding: 1px;
            text-align: center;
        }

        .no-border th,
        .no-border td {
            border: none;
            padding: 2px;
        }

        td {
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
            padding: 6px;
        }
    </style>
</head>

<body>
    @php
        $total_debit = 0;
        $total_credit = 0;
        $chknumber = '';
    @endphp

    <div backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position:absolute; width:100%; height: 7mm; left:0mm; top: 5mm;">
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
                                    <div style="font-weight: bold; text-transform: uppercase;">REVOLVING FUND VOUCHER</div>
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

                    <table class="no-border">
                        @foreach ($body as $rfv_head)
                        @php
                        $chknumber = $rfv_head->chknumber;
                        @endphp
                            <tr class="rfv-head">
                                <td align="left" width="35mm">Pay To</td>
                                <td width="105mm"> : {{ $rfv_head['payee'] }}</td>
                                <td width="18mm" align="left">No.</td>
                                <td width="35mm" align="left"> : {{ $rfv_head['rfvnum'] }}</td>
                            </tr>
                            <tr class="rfv-head">
                                <td align="left">Amount in words</td>
                                <td align="left"> : {{ $rfv_head['amountStr'] }}</td>
                                <td align="left">Date</td>
                                <td align="left"> : {{ $rfv_head['rfvdate'] }}</td>
                            </tr>
                            <tr class="rfv-head">
                                <td align="left">In Payment for</td>
                                <td> : {{ $rfv_head['remarks'] }}</td>
                                <td align="left">Amount</td>
                                <td align="left"> : {{ number_format($rfv_head['rfvamount']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </thead>

            <table style="border-collapse: collapse; width: 100%;">
                @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rfv-table-header')
                <tbody>
                    @foreach ($final as $row)
                        <tr style="font-size: 10x;">
                            <td style="text-align:left; padding: 3px; border-left: 1px solid black; border-right: 1px solid black;">
                                {{ $row['acctcode'] }}
                            </td>
                            <td style="text-align:left; padding: 3px; border-left: 1px solid black; border-right: 1px solid black;">
                                {{ $row['acctname'] }}
                            </td>
                            <td style="text-align:right; padding: 3px; border-left: 1px solid black; border-right: 1px solid black;">
                                {{ number_format($row['debit'], 2) }}
                            </td>
                            <td style="text-align:right; padding: 3px; border-left: 1px solid black; border-right: 1px solid black;">
                                {{ number_format($row['credit'], 2) }}
                            </td>
                        </tr>

                        @php
                            $total_credit += $row['credit'];
                            $total_debit += $row['debit'];
                        @endphp
                    @endforeach

                    <tr>
                        <th colspan="2" style="text-align:right; padding: 6px; border: solid black 1px;">
                            TOTAL:
                        </th>
                        <th style="text-align:right; padding: 6px; border: solid black 1px;">
                            {{ number_format($total_debit, 2) }}
                        </th>
                        <th style="text-align:right; padding: 6px; border: solid black 1px;">
                            {{ number_format($total_credit, 2) }}
                        </th>
                    </tr>
                </tbody>
            </table>

                <table style="width: 100%; border-collapse: collapse; margin-top: -5px;">
                    <tr style="font-size: 10px;">
                        <td style="width: 20%; border-left: 1px solid black; border-right: 1px solid black; border-bottom: 1px solid black; padding: 6px;">
                            <strong>Terms:</strong>
                        </td>
                           <td style="width: 20%; border-left: 1px solid black; border-right: 1px solid black; border-bottom: 1px solid black; padding: 6px;">
                            <strong>Due Date:</strong>
                        </td>
                        <td style="width: 40%; border-left: 1px solid black; border-right: 1px solid black; border-bottom: 1px solid black; padding: 6px;">
                            <strong>Check No.: {{ $chknumber }}</strong>
                        </td>
                        <td style="width: 20%; border-left: 1px solid black; border-right: 1px solid black; border-bottom: 1px solid black; padding: 6px;">
                            <strong>Due Paid:</strong>
                        </td>
                    </tr>
                </table>
            <table style="border-collapse: separate; border-spacing: 10px 6px; width: 100%; margin-top: 20px;">
                <tr style="font-size: 10px;">
                    <td rowspan="2" style="width: 20%; padding: 6px;"><strong>Prepared By</strong></td>
                    <td rowspan="2" style="width: 20%; padding: 6px;"><strong>Audited By</strong></td>
                    <td rowspan="2" style="width: 20%; padding: 6px;"><strong>Checked By</strong></td>
                    <td rowspan="2" style="width: 20%; padding: 6px;"><strong>Approved By</strong></td>
                    <td rowspan="2" style="width: 20%; padding: 6px;"><strong>Received By</strong></td>
                </tr>
                <tr>&nbsp</tr>
                <tr style="font-size: 10px;">
                    <td style="width: 20%; border-top: 1px solid black;">
                        {{ $signatories->preparedby }}
                    </td>
                    <td style="width: 20%; border-top: 1px solid black;">
                        {{ $signatories->auditedby }}
                    </td>
                    <td style="width: 20%; border-top: 1px solid black;">
                        {{ $signatories->checkedby }}
                    </td>
                    <td style="width: 20%; border-top: 1px solid black;">
                        {{ $signatories->approvedby }}
                    </td>
                    <td style="width: 20%; border-top: 1px solid black;"></td>
                </tr>
            </table>
            </table>
        </div>
    </div>
</body>

</html>
