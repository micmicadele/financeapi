<!DOCTYPE html>
<o lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Journal Voucher</title>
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

            /* Footer Styles */
            footer {
                position: fixed;
                bottom: -45px;
                left: 0px;
                right: 0px;
                border: none;

            }

            header {
                position: fixed;
                top: 10mm;
                left: 0px;
                right: 0px;
                height: 50px;
            }

            .page-number:before {
                content: "Page: " counter(page);
            }

            .payment-received {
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
        {{-- Footer --}}
        @include('Finance.components.page-footer', ['footer_remarks' => ''])

        <page backtop="50mm" height="8" backbottom="5mm" height="8" backleft="1mm" height="8" backright="1mm"
            height="8">
            @include(
                'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.components.journal-voucher-header-main',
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
            <table style="font-size:12px; position:relative; width:100%;  left:0mm; top:25mm; color:#222;">
                <tr>
                    <th style="text-align: center; border: solid black 1px">Account Code</th>
                    <th colspan="2" style="text-align: center; border: solid black 1px">Account Name</th>
                    <th style="text-align: center; border: solid black 1px">Debit</th>
                    <th style="text-align: center; border: solid black 1px">Credit</th>
                </tr>
                @foreach ($body as $row)
                    <tr>
                        <td>{{ $row['acctcode'] ?? '-' }}</td>
                        <td colspan="2">{{ $row['acctname'] ?? '-' }}</td>
                        <td style='text-align: right'>{{ isset($row['debit']) ? number_format($row['debit'], 2) : '-' }}
                        </td>
                        <td style='text-align: right'>
                            {{ isset($row['credit']) ? number_format($row['credit'], 2) : '-' }}</td>
                    </tr>
                    @php
                        $total_debit += $row['debit'] ?? 0;
                        $total_credit += $row['credit'] ?? 0;
                        $row_count += 1;
                    @endphp

                    @if ($row_count > 41 && $row_count != 41)
                        @include(
                            'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.components.journal-voucher-page-cut',
                            ['header' => $header]
                        )
                        @php
                            $row_count = 1;
                        @endphp
                    @endif
                @endforeach
                <tr>
                    <td colspan="3" style=' text-align: right;'><strong>TOTAL</strong></td>
                    <td style=' text-align: right;  border-top: solid black 1px'>{{ number_format($total_debit, 2) }}
                    </td>
                    <td style=' text-align: right;  border-top: solid black 1px'>{{ number_format($total_credit, 2) }}
                    </td>
                </tr>


            </table>
            <div class="payment-received">
                <table style="border-collapse: collapse; width: 100%;">
                    <tr>
                        <th style="text-align:center; border: 1px solid #000; font-size: 12px">PREPARED BY</th>
                        <th style="text-align:center; border: 1px solid #000; font-size: 12px">CHECKED BY</th>
                        <th style="text-align:center; border: 1px solid #000; font-size: 12px">APPROVED BY</th>

                    </tr>
                    <tr>
                        <td
                            style="border-right: 1px solid #000; border-left: 1px solid #000; border-bottom: none; border-top: none;">
                        </td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                    </tr>
                    <tr>
                        <td
                            style="border-right: 1px solid #000; border-left: 1px solid #000; border-bottom: none; border-top: none;">
                        </td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                        <td style="border-right: 1px solid #000; border-bottom: none; border-top: none;"></td>
                    </tr>
                    <tr>
                        <td
                            style="font-size: 9px; height: 15mm;  text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            <b> {{ $data['sign1'] }}</b>
                        </td>
                        <td
                            style="font-size: 9px; height: 15mm;  text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            <b> {{ $data['sign2'] }}</b>
                        </td>
                        <td
                            style="font-size: 9px; height: 15mm;  text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;">
                            <b>{{ $data['sign3'] }}</b>
                        </td>
                    </tr>
                </table>
            </div>
    </body>

    </html>
