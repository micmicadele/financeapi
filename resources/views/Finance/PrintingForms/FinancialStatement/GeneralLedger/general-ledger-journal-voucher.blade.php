<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal Voucher</title>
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
    </style>
</head>

<body>
    @include('Finance.components.page-footer')

    <header>
        <table style="font-size: 14px; width: 100%;">
            <tr>
                <td>
                    <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
                    <div style="text-transform: uppercase; width: 100%;">{{ $header['branch_details']->BrLoc }}
                    </div>
                    <div style="font-style: italic; width: 100%;">{{ $header['cut_off_date'] }}</div>
                </td>
            </tr>
        </table>
    </header>

    @php
        $total_debit = 0;
        $total_credit = 0;
        $row_count = 0;
        $var_total = 0;
    @endphp

    <page backtop="50mm" height="8" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position: relative; max-width: 100%; overflow-y: auto;">
            <table style="font-size:12px; position:relative; width:100%; left:0mm; top:15mm;">
                <tr>
                    <th style="border: solid black 1px; width: 30mm;">Account Code</th>
                    <th colspan="2" style="text-align: center; border: solid black 1px;">Account Name</th>
                    <th style="text-align: center; border: solid black 1px; width: 25mm;">Debit</th>
                    <th style="text-align: center; border: solid black 1px; width: 25mm;">Credit</th>
                </tr>

                @foreach($body as $row)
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

                                @if ($row_count > 23 && $row_count != 23)
                                    @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.journal-voucher-page-cut', ['header' => $header])
                                    @php $row_count = 1; @endphp
                                @endif
                @endforeach
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right;"><strong>TOTAL: </strong></td>
                        <td style="text-align: right; border-top: solid black 1px;">{{ number_format($total_debit, 2) }}
                        </td>
                        <td style="text-align: right; border-top: solid black 1px;">
                            {{ number_format($total_credit, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>

            <div class="payment-received">
                <table style="border-collapse: collapse; width: 100%;">
                    <tr>
                        <th style="text-align:center; border: 1px solid #000;">PREPARED BY</th>
                        <th style="text-align:center; border: 1px solid #000;">CHECKED BY</th>
                        <th style="text-align:center; border: 1px solid #000;">APPROVED BY</th>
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
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none; height: 12mm;">
                            <b>{{$data['sign1']}}</b>
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;  height: 12mm;">
                            <b>{{$data['sign2']}}</b>
                        </td>
                        <td
                            style="font-size: 6px; text-align: center; vertical-align: bottom; border: 1px solid #000; border-top: none;  height: 12mm;">
                            <b>{{$data['sign3']}}</b>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </page>
</body>

</html>
