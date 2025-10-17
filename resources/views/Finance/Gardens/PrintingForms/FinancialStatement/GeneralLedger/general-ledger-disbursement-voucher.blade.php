<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disbursement Voucher</title>
    <style>
        @page {
            margin: 30px 25px;
        }

        body {
            font-family: Arial, sans-serif;
            margin-top: 20px;
            margin-bottom: 20px;
            color: #333;
            position: relative;
            padding-bottom: 3mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: none;
        }

        header {
            position: fixed;
            top: 10mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            border: none;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .payment-received {
            font-size: 12px;
            position: absolute;
            bottom: 0mm;
            left: 0;
            width: 194mm;
        }

        .no-border {
            border: none;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_remarks' => ''])
    <page backtop="50mm" backbottom="5mm" backleft="1mm" backright="1mm" height="8">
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

        <table style="font-size:12px; position:relative; top:32mm; color:#222;">
            <thead>
                <tr>
                    <th style="text-align: center; border: solid black 1px">Account Code</th>
                    <th colspan="2" style="text-align: center; border: solid black 1px">Account Name</th>
                    <th style="text-align: center; border: solid black 1px">Debit</th>
                    <th style="text-align: center; border: solid black 1px">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($details as $row)
                    <tr>
                        <td>{{ $row['acctcode'] ?? '-' }}</td>
                        <td colspan="2">{{ $row['acctname'] ?? '-' }}</td>
                        <td style='text-align: right;'>
                            {{ isset($row['debit']) ? number_format($row['debit'], 2) : '-' }}</td>
                        <td style='text-align: right;'>
                            {{ isset($row['credit']) ? number_format($row['credit'], 2) : '-' }}</td>
                    </tr>
                    @php
                        $total_debit += $row['debit'] ?? 0;
                        $total_credit += $row['credit'] ?? 0;
                        $row_count += 1;
                    @endphp
                @endforeach
                <tr>
                    <td colspan="3" style="text-align: right;"><strong>TOTAL</strong></td>
                    <td style="text-align: right; border-top: solid black 1px">{{ number_format($total_debit, 2) }}</td>
                    <td style="text-align: right; border-top: solid black 1px">{{ number_format($total_credit, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="payment-received">
            <table>
                @if (count($various) > 0 && count($various) < 19)
                    <tr>
                        <th colspan="2" style="border: 1px solid #fff; text-align: center; background-color: #ccc;">
                            <b>NAME ON CHECK</b>
                        </th>
                        <th style="border: 1px solid #fff; text-align: center; background-color: #ccc;"><b>TIN</b></th>
                        <th style="border: 1px solid #fff; text-align: center; background-color: #ccc;"><b>AMOUNT</b>
                        </th>
                    </tr>
                    @foreach ($various as $row)
                        <tr>
                            <td colspan="2" style="border: none;">{{ $row['payee'] }}</td>
                            <td style="border: none; text-align: center;">{{ $row['tin'] }}</td>
                            <td style="border: none; text-align: right;">{{ number_format($row['amount'], 2) }}</td>
                        </tr>
                        @php $var_total += $row['amount'] ?? 0; @endphp
                    @endforeach
                    <tr>
                        <td colspan="4" style="text-align: right; border: none;"><b>Total:
                                {{ number_format($var_total, 2) }}</b></td>
                    </tr>
                @else
                @endif

                <tfoot>
                    <tr>
                        @if ($row_count > 41)
                            <td colspan="4" class="no-border">
                                <table
                                    style="font-size:11px; position:relative; top: 45mm; height:70mm; left:0mm; color:#222; width: 100%; border-collapse: collapse; ">
                                    <tr>
                                        <th style="text-align: left; border: none; border-bottom: 1px solid #ccc;">
                                            <strong>No. {{ $data['dvnumber'] }}</strong>
                                        </th>
                                    </tr>
                                    <tr>
                                        <td style="border: none; border-bottom: 1px solid #ccc;"><b>Date Prepared:
                                            </b>{{ $data['dvdate'] }}
                                        </td>
                                        <td rowspan="4"
                                            style=" padding-left: 50px; border: none; text-align: left; word-wrap: break-word;">
                                            <u><b>PARTICULARS: </b></u>
                                            {{ $data['particulars'] }}

                                        </td>
                                    </tr>
                                    <tr>
                                        <td
                                            style="width: 30%; border: none; border-bottom: 1px solid #ccc; word-wrap: break-word;">
                                            <b>Payee:</b>
                                            {{ $data['payee'] }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border: none; border-bottom: 1px solid #ccc;"><b>Due Date:</b>
                                            {{ $data['duedate'] }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border: none; border-bottom: 1px solid #ccc;"><b>Terms:</b>
                                            {{ $data['terms'] }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        @endif
                    </tr>
                    <tr>
                        <th style="border: none; font-size: 8px; width: 100%; text-align: left;">Check Name:
                            {{ $data['payee'] }}</th>
                    </tr>
                    <tr>
                        <th colspan="2" style="border: 1px solid black;">PAYMENT RECEIVED BY</th>
                        <th style="border: 1px solid black; width: 25mm">CHECK DATE</th>
                        <th style="border: 1px solid black;">BANK NAME</th>
                        <th style="border: 1px solid black;">CHECK NUMBER</th>
                    </tr>
                    <tr>
                        <td colspan='2'
                            style="height: 13mm; font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid black ">
                            (Signature over printed name)
                        </td>
                        <td style="border: 1px solid black;"></td>
                        <td style="border: 1px solid black;"></td>
                        <td style="border: 1px solid black;"></td>
                    </tr>
                    <tr>
                        <th style="border: 1px solid black;">PREPARED BY</th>
                        <th style="border: 1px solid black; width: 25mm">CHECKED BY</th>
                        <th style="border: 1px solid black; width: 25mm">AUDITED BY</th>
                        <th style="border: 1px solid black; width: 25mm">RECOMMENDING APPROVAL</th>
                        <th style="border: 1px solid black; width: 25mm">APPROVED BY</th>
                    </tr>
                    <tr>
                        <th
                            style="height: 13mm; font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid black ">
                            {{ $data['sign1'] }}</th>
                        <th
                            style="height: 13mm; font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid black ">
                            {{ $data['sign2'] }}</th>
                        <th
                            style="height: 13mm; font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid black ">
                            {{ $data['sign3'] }}</th>
                        <th
                            style="height: 13mm; font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid black ">
                            {{ $data['sign4'] }}</th>
                        <th
                            style="height: 13mm; font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid black ">
                            {{ $data['sign5'] }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </page>
</body>

</html>
