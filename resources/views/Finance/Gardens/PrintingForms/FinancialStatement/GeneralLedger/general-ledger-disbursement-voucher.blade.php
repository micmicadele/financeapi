<!DOCTYPE html>
<o lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Disbursement Voucher</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin-top: 20px;
                margin-bottom: 20px;
                color: #333;
                position: relative;
                padding-bottom: 3mm;
            }

            table {
                width: 101%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: none;
            }

            th,
            td {
                border: 1px solid #ccc;
                padding: 8px;
                text-align: left;
                font-size: 11px;
            }

            thead th {
                border: 1px solid #ccc;
            }

            .text-right {
                text-align: right;
            }

            thead {
                display: table-header-group;
            }

            .header-logo img {
                left: -3;
                width: 250px;
                height: 70px;
                top: 16mm;
                position: absolute;
            }

            .branch-address {
                font-size: 8px;
                margin-bottom: 2mm;
            }

            .highlight-header {
                font-size: 24px;
                text-align: center;
                color: black;
                padding: 5px;
                border-bottom: 1px solid black;
                border-top: 1px solid black;

            }

            .header-refno {
                font-size: 18px;
                position: absolute;
                width: 100mm;
                text-align: right;
                right: 5mm;
                top: 15mm;
                color: black;
            }

            td.no-border {
                border: none;
            }

            /* Footer Styles */
            footer {
                position: fixed;
                bottom: -55px;
                left: 0px;
                right: 0px;
                border: none;
            }


            .footer p {
                margin: 0;
                border: none;
            }

            .page-number:before {
                content: "Page: " counter(page);
            }

            .payment-received {
                position: absolute;
                bottom: 10mm;
                /* Adjust this to control the space between the section and the footer */
                left: 0;
                width: 194mm;
            }

            .no-border {
                border: none;
            }

            footer.footer td {
                border: none;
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
                    /* Make sure it's on top */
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
        <page backtop="50mm" height="8" backbottom="5mm" height="8" backleft="1mm" height="8" backright="1mm"
            height="8">
            @include(
                'Finance.Gardens.PrintingForms.FinancialStatement.GeneralLedger.components.disbursement-voucher-header-main',
                [
                    'header' => $header,
                ]
            )

            @php
                $total_debit = 0;
                $total_credit = 0;
                $row_count = 0;
                $var_total = 0;
            @endphp
            <table style="font-size:9px; position:relative; width:101%;  left:0mm; top:70mm; color:#222;">
                <tr>
                    <th>Account Code</th>
                    <th colspan="2">Account Title</th>
                    <th style="text-align: center;">Debit</th>
                    <th style="text-align: center;">Credit</th>
                </tr>
                @foreach ($details as $row)
                    <tr>
                        <td>{{ $row['acctcode'] ?? '-' }}</td>
                        <td colspan="2">{{ $row['acctname'] ?? '-' }}</td>
                        <td class="text-right">{{ isset($row['debit']) ? number_format($row['debit'], 2) : '-' }}</td>
                        <td class="text-right">{{ isset($row['credit']) ? number_format($row['credit'], 2) : '-' }}</td>
                    </tr>
                    @php
                        $total_debit += $row['debit'] ?? 0;
                        $total_credit += $row['credit'] ?? 0;
                        $row_count += 1;
                    @endphp

                    @if ($row_count > 18 && $row_count != 18)
                        @include(
                            'Finance.Gardens.PrintingForms.FinancialStatement.GeneralLedger.components.disbursement-voucher-page-cut',
                            ['header' => $header]
                        )
                        @php
                            $row_count = 0;
                        @endphp
                    @endif
                @endforeach
                <!-- Total Row after all the data rows -->
                <tr>
                    <td colspan="3" class="text-right"><strong>TOTAL</strong></td>
                    <td class="text-right">{{ number_format($total_debit, 2) }}</td>
                    <td class="text-right">{{ number_format($total_credit, 2) }}</td>
                </tr>


                <!--   < Payment Received By Section -->
            </table>
            <div class="payment-received">
                <table style="border-collapse: collapse; width: 100%;">
                    @if (count($various) > 0 && count($various) < 11)
                        <tr style="border: none; ">
                            <th colspan='2'
                                style="border: 1px solid #ffffff; text-align: center; background-color: #cccccc;">
                                <b>NAME ON CHECK</b></th>
                            <th style="border: 1px solid #ffffff; text-align: center; background-color: #cccccc;">
                                <b>TIN</b></th>
                            <th style="border: 1px solid #ffffff; text-align: center; background-color: #cccccc;">
                                <b>AMOUNT</b></th>
                        </tr>
                        @foreach ($various as $row)
                            <tr>
                                <td colspan='2' style="border: none;">
                                    {{ $row['payee'] }}
                                </td>
                                <td style="border: none; text-align: center;">
                                    {{ $row['tin'] }}
                                </td>
                                <td style="border: none; text-align: right;">
                                    {{ number_format($row['amount'], 2) }}
                                </td>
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
                        <th style="border: none; font-size:8px">Check Name: {{ $data['payee'] }}</th>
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
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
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
                        <!-- Rows for signatures -->
                        <td rowspan="3"
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000;">
                            {{ $data['sign1'] }}
                        </td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                    </tr>
                    <tr>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                    </tr>

                    <tr>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            {{ $data['sign2'] }}
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            {{ $data['sign3'] }}
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            {{ $data['sign4'] }}
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            {{ $data['sign5'] }}
                        </td>
                    </tr>
            </div>
            <footer>
                <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                    <tr>
                        <td style='text-align: left; width: 50%; font-size:9px;'>
                            <b>{{ date('j-F Y h:i a') }}</b>
                        </td>
                        <td style="text-align: right; width: 50%; font-size:9px;">
                            <strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>
    </body>

    </html>
