<!DOCTYPE html>
<html lang="en">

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
            width: 250px;
            height: 70px;
        }

        .branch-address {
            font-size: 8px;
            margin-bottom: 2mm;
        }

        .highlight-header {
            font-size: 24px;
            background-color: #999999;
            color: black;
            padding: 5px;
            width: 185mm;
        }

        .header-refno {
            font-size: 18px;
            position: absolute;
            width: 100mm;
            text-align: right;
            right: 5mm;
            top: 27mm;
            color: black;
        }

        td.no-border {
            border: none;
        }

        /* Footer Styles */
        .footer {
            text-align: center;
            font-size: 12px;
            position: absolute;
            bottom: 0;
            left: 0;
            width: 194mm;
            color: #555;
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
            bottom: 40px;
            /* Adjust this to control the space between the section and the footer */
            left: 0;
            width: 194mm;
        }

        .container {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        @media print {
            .footer {
                position: static;
                margin-top: 20px;
            }

            .first-page-footer {
                position: relative;
                display: block;
                margin-top: 100mm;
                margin: 0;
                border: none;
                text-align: center;
                font-size: 12px;
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                color: #555;
            }

            tr {
                page-break-inside: avoid;
            }

            thead {
                display: table-header-group;
            }

            .content {
                flex: 1;
                page-break-after: always;
                /* Ensures proper page breaks */
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="content">
            <table>
                <thead>
                    <tr>
                        <td colspan="4" class="no-border">
                            <!-- Header Section -->
                            <div>
                                <h2 class="highlight-header"><b>DISBURSEMENT VOUCHER</b></h2>
                                <div class="header-logo">
                                    <img src="eg_logo.png" alt="Logo" />
                                </div>
                                <div class="header-refno">
                                    <h2><strong>No. {{ $data['dvnumber'] }}</strong></h2>
                                </div>

                                <div>
                                    <strong>{{ strtoupper($header['brloc']) }}</strong><br />
                                    <p class="branch-address">{{ strtoupper($header['address']) }}</p>
                                </div>
                            </div>

                            <!-- Header Details -->
                            <table>
                                <tr>
                                    <th>Date Prepared:</th>
                                    <td style="width: 165mm">{{ $data['dvdate'] }}</td>
                                </tr>
                                <tr>
                                    <th>Payee:</th>
                                    <td>{{ $data['payee'] }}</td>
                                </tr>
                                <tr>
                                    <th>Due Date:</th>
                                    <td>{{ $data['duedate'] }}</td>
                                </tr>
                                <tr>
                                    <th>Terms:</th>
                                    <td>{{ $data['terms'] }}</td>
                                </tr>
                                <tr>
                                    <th>Particulars:</th>
                                    <td>{{ $data['particulars'] }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Table Header -->
                    <tr>
                        <th>Account Code</th>
                        <th colspan="2">Account Title</th>
                        <th>Debit</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $total_debit = 0;
                        $total_credit = 0;
                        $row_count = 0;
                    @endphp

                    @foreach($details as $row)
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
                                                'Finance.PrintingForms.FinancialStatement.GeneralLedger.components.disbursement-voucher-page-cut',
                                                ['header' => $header]
                                            )
                                                        @php        $row_count = 0 @endphp
                                        @endif
                    @endforeach
                    <!-- Total Row after all the data rows -->
                    <tr>
                        <td colspan="3" class="text-right"><strong>TOTAL</strong></td>
                        <td class="text-right">{{ number_format($total_debit, 2) }}</td>
                        <td class="text-right">{{ number_format($total_credit, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Payment Received By Section -->
        </div>
        <div class="payment-received">
            <table style="border-collapse: collapse; width: 100%;">
                <th style="border: none; font-size:8px">Check Name: {{$data['payee']}}</th>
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
                        {{$data['sign1']}}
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
                        {{$data['sign2']}}
                    </td>
                    <td
                        style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                        {{$data['sign3']}}
                    </td>
                    <td
                        style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                        {{$data['sign4']}}
                    </td>
                    <td
                        style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                        {{$data['sign5']}}
                    </td>
                </tr>
            </table>
        </div>
        <footer class="footer">
            @include('Finance.components.page-footer', ['footer_details' => []])
        </footer>
    </div>
</body>

</html>
