<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>JV Transfer Summary</title>

<head>
    <style>
        @page {
            margin: 18px 10px 22px 10px;
        }

        body {
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7px;
            margin: 0;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            line-height: 1.05;
            padding: 1px 2px;
            vertical-align: middle;
        }

        th {
            border: 1px solid #000;
            font-size: 7px;
            font-weight: bold;
            text-align: center;
        }

        footer {
            bottom: -16px;
            left: 0;
            position: fixed;
            right: 0;
        }

        .header {
            font-size: 8px;
            font-weight: bold;
            line-height: 1.15;
            margin: 0 0 8px 18px;
            text-transform: uppercase;
        }

        .account {
            width: 19%;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .branch-heading {
            word-break: break-word;
        }

        .department {
            font-weight: bold;
            padding-top: 3px;
            text-decoration: underline;
        }

        .rule td {
            border-top: 1px solid #000;
            height: 1px;
            padding: 0;
        }

        .subtotal td,
        .grand-total td {
            font-weight: bold;
        }

        .label {
            text-align: right;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <footer>
        <table>
            <tr>
                <td style="border-top:1px solid #000; font-size:7px; text-align:left;">
                    Flow | Date Printed: <b>{{ $header->dateprinted }}</b>
                </td>
                <td style="border-top:1px solid #000; font-size:7px; text-align:right; width:12%;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>

    <div class="header">
        {{ $header->branchName }}
        <br>
        DETAILED LIST OF HEAD OFFICE EXPENSES TO BE TRANSFERRED FROM BRANCH TO BAESA
        <br>
        FOR THE MONTH OF {{ $header->period }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="account">ACCOUNT TITLE</th>
                @foreach ($branches as $branch)
                    <th class="branch-heading">
                        {{ strtoupper(trim($branch->branchLocation ?? $branch->brcode ?? '')) }}
                    </th>
                @endforeach
                <th>TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sections as $section)
                <tr>
                    <td class="department" colspan="{{ count($branches) + 2 }}">
                        {{ $section['code'] }} - {{ $section['label'] }}
                    </td>
                </tr>

                @foreach ($section['rows'] as $row)
                    <tr>
                        <td>{{ $row['acctname'] }}</td>
                        @foreach ($branches as $branch)
                            @php
                                $branchCode = trim($branch->brcode ?? '');
                                $amount = round(floatval($row['amounts'][$branchCode] ?? 0), 2);
                            @endphp
                            <td class="amount">{{ $amount == 0.0 ? '-' : number_format($amount, 2) }}</td>
                        @endforeach
                        <td class="amount"><b>{{ number_format($row['total'], 2) }}</b></td>
                    </tr>
                @endforeach

                <tr class="rule">
                    <td colspan="{{ count($branches) + 2 }}"></td>
                </tr>
                <tr class="subtotal">
                    <td class="label">SUB-TOTAL</td>
                    @foreach ($branches as $branch)
                        @php
                            $branchCode = trim($branch->brcode ?? '');
                            $amount = round(floatval($section['totals'][$branchCode] ?? 0), 2);
                        @endphp
                        <td class="amount">{{ number_format($amount, 2) }}</td>
                    @endforeach
                    <td class="amount">{{ number_format($section['total'], 2) }}</td>
                </tr>
                <tr>
                    <td colspan="{{ count($branches) + 2 }}" style="height:6px;"></td>
                </tr>
            @endforeach

            <tr class="grand-total">
                <td class="label">GRAND TOTAL</td>
                @foreach ($branches as $branch)
                    @php
                        $branchCode = trim($branch->brcode ?? '');
                        $amount = round(floatval($grandTotals[$branchCode] ?? 0), 2);
                    @endphp
                    <td class="amount">{{ number_format($amount, 2) }}</td>
                @endforeach
                <td class="amount">{{ number_format($grandTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>

</html>
