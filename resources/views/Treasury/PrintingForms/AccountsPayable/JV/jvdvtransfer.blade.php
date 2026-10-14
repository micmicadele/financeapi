<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>JV Transfer</title>

<head>
    <style>
        @page {
            margin: 45px 12px 72px 12px;
        }

        @page:first {
            margin: 10px 12px 72px 12px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #000;
        }

        table {
            border-collapse: collapse;
        }

        td,
        th {
            padding: 0;
            line-height: 1.1;
        }

        footer {
            position: fixed;
            bottom: -48px;
            left: 0;
            right: 0;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <footer style="height:auto; margin-left:5mm; margin-right:5mm;">
        <table class="page_footer" style="width: 100%; border-top: solid 1px #000;">
            <tr>
                <td style="text-align:left; width:90%; font-size:9px;">
                    Flow | Date Printed: <b>{{ $header->dateprinted }}</b>
                </td>
                <td style="text-align:right; width:10%; font-size:9px;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>
    @foreach ($pages as $page)
    <div style="page-break-after: {{ $loop->last ? 'auto' : 'always' }}; padding-bottom:18mm;">
        <table style="width: 100%; margin-top:2mm;">
            <tr>
                <td style="font-size:14px; font-weight:normal;">
                    {{ $header->branchName }}
                    <br>
                    {{ ($page['debitCredit'] ?? false) ? 'TRANSFER OF EXPENSES' : 'SHARING OF EXPENSES' }} FOR THE MONTH OF {{ $header->period }}
                    <br>JV NO. {{ $header->jvnumber }}
                </td>
            </tr>
        </table>

        <table style="width: 96%; margin: 7mm auto 0 auto; font-size:12px;">
            <tr>
                <th colspan="3" style="border:1px solid black; text-align:left; padding-left:1mm;">
                    FOR {{ $page['branchName'] }}
                </th>
            </tr>
            <tr>
                <th rowspan="2" style="width:68%; border:1px solid black; text-align:center;">ACCOUNT TITLE</th>
                <th colspan="2" style="width:32%; border:1px solid black; text-align:center;">{{ ($page['debitCredit'] ?? false) ? 'JV AMOUNTS' : 'AMOUNT TO TRANSFER' }}</th>
            </tr>
            <tr>
                <th style="width:16%; border:1px solid black; text-align:center;">{{ ($page['debitCredit'] ?? false) ? 'DEBIT' : 'SHARE' }}</th>
                <th style="width:16%; border:1px solid black; text-align:center;">{{ ($page['debitCredit'] ?? false) ? 'CREDIT' : 'TOTAL' }}</th>
            </tr>
        </table>

        <table style="width: 96%; margin: 2mm auto 0 auto; font-size:13px;">
            @foreach ($page['sections'] as $section)
            <tbody style="page-break-inside: avoid; break-inside: avoid;">
            <tr>
                <td colspan="3" style="padding-top:2mm; text-decoration:underline;">
                    {{ $section['label'] }}
                </td>
            </tr>

            @foreach ($section['rows'] as $row)
            <tr>
                <td style="width:68%;">{{ $row['acctname'] }}</td>
                <td style="width:16%; text-align:right;">{{ number_format($row['debit'] ?? $row['share'], 2) }}</td>
                <td style="width:16%; text-align:right;">{{ number_format($row['credit'] ?? $row['total'], 2) }}</td>
            </tr>
            @endforeach

            <tr>
                <td></td>
                <td colspan="2" style="border-top:2px solid black; height:1mm;"></td>
            </tr>
            <tr>
                <td style="text-align:right; font-weight:bold; padding-right:8mm;">SUB TOTAL</td>
                <td style="text-align:right; font-weight:bold;">{{ number_format($section['debitTotal'] ?? $section['shareTotal'], 2) }}</td>
                <td style="text-align:right; font-weight:bold;">{{ number_format($section['creditTotal'] ?? $section['grandTotal'], 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" style="height:3mm;"></td>
            </tr>
            </tbody>
            @endforeach

            <tr>
                <td style="text-align:right; font-weight:bold; padding-right:8mm; padding-top:2mm;">GRAND TOTAL</td>
                <td style="text-align:right; font-weight:bold; border-top:2px solid black; padding-top:1mm;">
                    {{ number_format($page['debitTotal'] ?? $page['shareTotal'], 2) }}
                </td>
                <td style="text-align:right; font-weight:bold; border-top:2px solid black; padding-top:1mm;">
                    {{ number_format($page['creditTotal'] ?? $page['grandTotal'], 2) }}
                </td>
            </tr>
        </table>
    </div>
    @endforeach
</body>

</html>