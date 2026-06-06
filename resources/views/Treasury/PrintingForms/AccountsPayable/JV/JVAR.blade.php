<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>JV AR # {{ $header->jvnumber }}</title>

<head>
    <style>
        @page {
            margin: 10px 10px 72px 10px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #000;
        }

        footer {
            position: fixed;
            bottom: -48px;
            left: 0;
            right: 0;
        }

        table {
            border-collapse: collapse;
        }

        td,
        th {
            padding: 0;
            line-height: 1.2;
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
    <page backtop="35mm" backbottom="28mm" backleft="1mm" backright="1mm">
        <header>
            <table style="width: 100%; margin-top:5mm;">
                <tr>
                    <td style="background-color:#666666; text-align: left; font-size: 18px; font-weight: bold; padding-left:15px; height:10mm; width:5%;"></td>
                    <td
                        style="background-color:#999999; text-align:left; font-size:18px; font-weight:bold; padding-left:10px; height:10mm; width:65%;">
                        UNREALIZED GROSS PROFIT JOURNAL VOUCHER
                    </td>
                    <td
                        style="background-color:#999999; text-align: left; font-size: 26px; font-weight: bold; padding-left:10px; height:10mm; width:25%;">
                        NO. {{ $header->jvnumber }}
                    </td>
                </tr>
            </table>

            <table style="width: 100%; margin-top:8mm;">
                <tr>
                    <td style="width: 100%; text-align:left; vertical-align:middle; padding-left:8mm;">
                        <span style="font-size:24px; font-weight:bold;">
                            {{ strtoupper($header->branchName) }}
                        </span>
                        <br>
                        <span style="font-size:18px;">{{ strtoupper($header->branchLocation) }}</span>
                        <br>
                        <span style="font-size:10px;">{{ strtoupper($header->branchAddress) }}</span>
                    </td>
                </tr>
            </table>
        </header>

        <table style="width: 96%; margin-left:5mm; margin-right:5mm; margin-top: 8mm; font-size:11px;">
            <tr style="text-align:center;">
                <th style="width:11%; border:1px solid black;">ACCOUNT<br>CODE</th>
                <th style="width:32%; border:1px solid black;">ACCOUNT NAME</th>
                <th style="width:12%; border:1px solid black;">CN# / YEAR</th>
                <th style="width:27%; border:1px solid black;">AREA</th>
                <th style="width:9%; border:1px solid black;">DEBIT</th>
                <th style="width:9%; border:1px solid black;">CREDIT</th>
            </tr>

            @php
            $totalDebit = 0;
            $totalCredit = 0;
            @endphp

            @foreach ($body as $row)
            @php
            $debit = floatval($row['debit']);
            $credit = floatval($row['credit']);
            $totalDebit += $debit;
            $totalCredit += $credit;
            $contract = trim(($row['contractnumber'] ?? '') . ' / ' . ($row['contractyear'] ?? ''), ' /');
            @endphp
            <tr>
                <td style="font-size:12px; padding-left:1mm;">{{ $row['acctcode'] }}</td>
                <td style="font-size:11px;">{{ strtoupper($row['acctname']) }}</td>
                <td style="font-size:11px;">{{ strtoupper($contract) }}</td>
                <td style="font-size:11px;">{{ strtoupper($row['areaid']) }}</td>
                <td style="font-size:12px; text-align:right;">{{ $debit == 0 ? '' : number_format($debit, 2) }}</td>
                <td style="font-size:12px; text-align:right;">{{ $credit == 0 ? '' : number_format($credit, 2) }}</td>
            </tr>
            @endforeach

            <tr>
                <td colspan="4" style="text-align:right; letter-spacing:5px; padding-top:5mm; padding-right:5mm;">TOTAL</td>
                <td style="text-align:right; border-top:2px solid black; padding-top:2mm;">
                    {{ $totalDebit > 0 ? number_format($totalDebit, 2) : '' }}
                </td>
                <td style="text-align:right; border-top:2px solid black; padding-top:2mm;">
                    {{ $totalCredit > 0 ? number_format($totalCredit, 2) : '' }}
                </td>
            </tr>
        </table>

        @if ($header->cancelledLabel || $header->draftLabel)
        <div style="font-size:30px; color:red; letter-spacing:7px; text-align:center; margin-top:8mm;">
            {{ $header->cancelledLabel ?: $header->draftLabel }}
        </div>
        @endif
    </page>
</body>

</html>