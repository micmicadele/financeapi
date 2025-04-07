<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disbursement Voucher</title>
    <style>
        @page {
            margin: 50px 25px 0px;
        }

        header {
            position: fixed;
            top: -20px;
            left: 0;
            right: 0;
            height: 50px;
        }

        thead tr th {
            margin-bottom: 10mm;
            border: 1px solid black;
            text-align: center;
            height: 8px;
        }

        tbody {
            margin-bottom: 10mm;
        }

        footer {
            bottom: 0;
            position: fixed;
            left: 0;
            right: 0;
            height: 50px;
        }

        table {
            width: 100%;
            font-size: 12px;
            border-collapse: collapse;
        }

        body {
            margin-bottom: 40px;
            margin-top: 0;
            padding: 0;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .page-break {
            page-break-after: always;
        }

        .payment-received {
            position: absolute;
            bottom: 15mm;
            left: 0;
            width: 100%;
        }

        @media print {
            .footer {
                border: none;
                position: fixed;
                bottom: -60px;
                left: 0;
                width: 100%;
                background-color: white;
                text-align: center;
                font-size: 11px;
                color: #555;
                z-index: 9999;
            }

            .first-page-footer {
                position: relative;
                display: block;
                margin-top: 100mm;
                margin: 0;
                border: none;
                text-align: center;
                font-size: 11px;
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                color: #555;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer')

    <header>
        <table style="font-size: 14px; width: 100%;">
            <tr>
                <td>
                    <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
                    <div style="text-transform: uppercase; width: 100%;">{{ $header['branch_details']->BrLoc }}</div>
                    <div style="font-style: italic; width: 100%;">{{ $header['cut_off_date'] }}</div>
                </td>
            </tr>
        </table>
    </header>

    <page backtop="50mm" backbottom="5mm" backleft="1mm" backright="1mm">
        @php
$total_debit = 0;
$total_credit = 0;
$row_count = 0;
$var_total = 0;
        @endphp
        <table style="font-size:12px; position:relative; width:100%; left:0mm; top:15mm; color:#222;">
            <tr>
                <th style="border: solid black 1px; width: 30mm;">Account Code</th>
                <th colspan="2" style="text-align: center; border: solid black 1px;">Account Name</th>
                <th style="text-align: center; border: solid black 1px; width: 25mm;">Debit</th>
                <th style="text-align: center; border: solid black 1px; width: 25mm;">Credit</th>
            </tr>
            @foreach($details as $row)
                        <tr>
                            <td>{{ $row['acctcode'] ?? '-' }}</td>
                            <td colspan="2">{{ $row['acctname'] ?? '-' }}</td>
                            <td style="text-align: right;">{{ isset($row['debit']) ? number_format($row['debit'], 2) : '-' }}</td>
                            <td style="text-align: right;">{{ isset($row['credit']) ? number_format($row['credit'], 2) : '-' }}</td>
                        </tr>
                        @php
    $total_debit += $row['debit'] ?? 0;
    $total_credit += $row['credit'] ?? 0;
    $row_count += 1;
                        @endphp
            @endforeach
            <!-- Total Row after all the data rows -->
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right;"><strong>TOTAL: </strong></td>
                    <td style="text-align: right; border-top: solid black 1px;">{{ number_format($total_debit, 2) }}
                    </td>
                    <td style="text-align: right; border-top: solid black 1px;">
                        {{ number_format($total_credit, 2) }}
                    </td>
                </tr>

                @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.disbursement-voucher-page-cut', ['header' => $header])
            </tfoot>
        </table>

        <!-- Payment Received By Section -->
        <div class="payment-received">
            <table style="border-collapse: collapse; width: 100%;">
                @if (count($various) > 0 && count($various) < 11)
                            <tr style="border: none;">
                                <th colspan='2' style="border: 1px solid #ffffff; text-align: center; background-color: #cccccc;">
                                    <b>NAME ON CHECK</b>
                                </th>
                                <th style="border: 1px solid #ffffff; text-align: center; background-color: #cccccc;">
                                    <b>TIN</b>
                                </th>
                                <th style="border: 1px solid #ffffff; text-align: center; background-color: #cccccc;">
                                    <b>AMOUNT</b>
                                </th>
                            </tr>
                            @foreach ($various as $row)
                                        <tr>
                                            <td colspan='2' style="border: none;">{{ $row['payee'] }}</td>
                                            <td style="border: none; text-align: center;">{{ $row['tin'] }}</td>
                                            <td style="border: none; text-align: right;">{{ number_format($row['amount'], 2) }}</td>
                                        </tr>
                                        @php
        $var_total += $row['amount'] ?? 0;
                                        @endphp
                            @endforeach
                            <tr>
                                <td colspan='4' style='text-align: right; border: none;'>
                                    <b>Total: {{ number_format($var_total) }}</b>
                                </td>
                            </tr>
                @else
                    <th style="border: none; font-size: 8px">Check Name: {{$data['payee']}}</th>
                @endif

                <tr>
                    <th colspan="2" style="border: 1px solid #000;">PAYMENT RECEIVED BY</th>
                    <th style="border: 1px solid #000;">CHECK DATE</th>
                    <th style="border: 1px solid #000;">BANK NAME</th>
                    <th style="border: 1px solid #000;">CHECK NUMBER</th>
                </tr>
                <tr>
                    <!-- Row for Signature over printed name spanning three rows -->
                    <td rowspan="3" colspan="2"
                        style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000;">
                        (Signature over printed name)
                    </td>
                    <td style="border-right: 1px solid #000; border-bottom: none; border-top: none; height: 10mm;"></td>
                    <td style="border-right: 1px solid #000; border-bottom: none; border-top: none; height: 10mm;"></td>
                    <td style="border-right: 1px solid #000; border-bottom: none; border-top: none; height: 10mm;"></td>
                </tr>
                <tr>
                    <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                    <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                    <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                </tr>
                <tr>
                    <td style="border-right: 1px solid #000; border-bottom: 1px solid #000; border-top: none;"></td>
                    <td style="border-right: 1px solid #000; border-bottom: 1px solid #000; border-top: none;"></td>
                    <td style="border-right: 1px solid #000; border-bottom: 1px solid #000; border-top: none;"></td>
                </tr>
                <tr>
                    <th style="border: 1px solid #000;">PREPARED BY</th>
                    <th style="border: 1px solid #000;">CHECKED BY</th>
                    <th style="border: 1px solid #000;">AUDITED BY</th>
                    <th style="border: 1px solid #000;">RECOMMENDING APPROVAL</th>
                    <th style="border: 1px solid #000;">APPROVED BY</th>
                </tr>
                <tr>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none; height: 12mm;">
                            <b>{{$data['sign1']}}</b>
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none; height: 12mm;">
                            <b>{{$data['sign2']}}</b>
                        </td>
                          <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none; height: 12mm;">
                            <b>{{$data['sign3']}}</b>
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;  height: 12mm;">
                            <b>{{$data['sign4']}}</b>
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;  height: 12mm;">
                            <b>{{$data['sign5']}}</b>
                        </td>
                    </tr>
            </table>
        </div>
    </page>
</body>

</html>
