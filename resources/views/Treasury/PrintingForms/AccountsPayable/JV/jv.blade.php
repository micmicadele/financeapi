<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>JV # {{ $header->jvnumber }}</title>

<head>
    <style>
        @page {
            margin: 10px 10px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #000;
        }

        footer {
            position: fixed;
            bottom: 10px;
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

@php
$logo = 'eg.png';

if (trim($header->company) == 'VENTURES') {
$logo = 'batven.png';
} elseif (trim($header->company) == 'CREMATORY') {
$logo = 'ecc.png';
} elseif (trim($header->company) == 'MORTUARY') {
$logo = 'chapels.png';
} elseif (trim($header->company) == 'KIA') {
$logo = 'plmi.png';
} elseif (trim($header->company) == 'GARDEN PAWS') {
$logo = 'pet.png';
}
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <header>
            <table style="width: 100%; margin-top:5mm;">
                <tr>
                    <td style="background-color:#666666; text-align: left; font-size: 18px; font-weight: bold; padding-left:15px; height:10mm; width:5%;"></td>
                    <td
                        style="background-color:#999999; text-align:left; font-size:18px; font-weight:bold; padding-left:15px; height:10mm; width:60%;">
                        JOURNAL VOUCHER
                    </td>
                    <td
                        style="background-color:#999999; text-align: right; font-size: 26px; font-weight: bold; padding-right:5mm; height:10mm; width:35%; white-space: nowrap;">
                        NO. {{ $header->jvnumber }}
                    </td>
                </tr>
            </table>

            <table style="width: 100%; margin-top:8mm;">
                <tr>
                    <td style="width: 16%; text-align:center;">
                        <img src={{ $logo }} height=85 width="auto" />
                    </td>
                    <td style="width: 84%; text-align:left; vertical-align:middle;">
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

        <table style="width: 100%; margin-top: 2mm; padding-left:5mm; padding-right:5mm; font-size:14px;">
            <tr>
                <td colspan="2"
                    style=" text-align: left; font-size: 12px; font-weight: bold; padding-left:15px; height:6mm; width:70%;">
                </td>
                <td
                    style="font-size:30px; color:red; letter-spacing:3px; text-align:left; padding-top:0; padding-left:75mm;">
                    {{ $header->cancelledLabel ?: $header->draftLabel }}
                </td>
            </tr>
            <tr>
                <td style="width: 7%;">Date Prepared</td>
                <td style="width: 2%;">:</td>
                <td style="width: 35%;">{{ $header->jvdate }}</td>
            </tr>
            <tr>
                <td>Book Date</td>
                <td>:</td>
                <td>{{ $header->bookdate }}</td>
            </tr>
        </table>

        <div style="margin-top: 9mm; padding-left:5mm; padding-right:5mm;">
            <span style="text-decoration:underline; font-size:14px;">PARTICULARS</span>
            <p style="font-size:14px; margin-top:1mm;">{{ $header->particulars }}</p>
        </div>

        <table style="width: 94%; margin-left:5mm; margin-right:5mm; margin-top:5mm; font-size:11px;">
            <tr style="text-align:center;">
                <th style="width:17%; border:1px solid black;">ACCOUNT CODE</th>
                <th style="width:47%; border:1px solid black;">ACCOUNT NAME</th>
                <th style="width:18%; border:1px solid black;">DEBIT</th>
                <th style="width:18%; border:1px solid black;">CREDIT</th>
            </tr>

            @php
            $totalDebit = 0;
            $totalCredit = 0;
            @endphp

            @foreach ($body as $acc)
            @php
            $debit = floatval($acc['debit']);
            $credit = floatval($acc['credit']);
            $totalDebit += $debit;
            $totalCredit += $credit;
            @endphp
            <tr>
                <td style="text-align:left; padding-left:1mm;">{{ $acc['acctcode'] }}</td>
                <td style="text-align:left;">{{ $acc['acctname'] }}</td>
                <td style="text-align:right;">{{ $debit > 0 ? number_format($debit, 2) : '' }}</td>
                <td style="text-align:right;">{{ $credit > 0 ? number_format($credit, 2) : '' }}</td>
            </tr>
            @endforeach

            <tr>
                <td colspan="2" style="text-align:right; letter-spacing:5px; padding-top:2mm; padding-right:5mm; font-weight:bold;">TOTAL</td>
                <td style="text-align:right; border-top:2px solid black; padding-top:2mm; font-weight:bold;">
                    {{ $totalDebit > 0 ? number_format($totalDebit, 2) : '' }}
                </td>
                <td style="text-align:right; border-top:2px solid black; padding-top:2mm; font-weight:bold;">
                    {{ $totalCredit > 0 ? number_format($totalCredit, 2) : '' }}
                </td>
            </tr>
        </table>

        <footer style="height:auto; margin-left:5mm; margin-right:5mm;">
            <table style="width: 100%; font-size:10px; text-align:center;">
                <tr>
                    <th style="width:33.33%; height:7mm; border:1px solid black;">PREPARED BY</th>
                    <th style="width:33.33%; height:7mm; border:1px solid black;">CHECKED BY</th>
                    <th style="width:33.33%; height:7mm; border:1px solid black;">APPROVED BY</th>
                </tr>
                <tr>
                    <td style="width:33.33%; height:15mm; vertical-align:bottom; border:1px solid black;">
                        {{ $signatories->preparedby }}
                    </td>
                    <td style="width:33.33%; height:15mm; vertical-align:bottom; border:1px solid black;">
                        {{ $signatories->checkedby }}
                    </td>
                    <td style="width:33.33%; height:15mm; vertical-align:bottom; border:1px solid black;">
                        {{ $signatories->approvedby }}
                    </td>
                </tr>
            </table>
            <table class="page_footer" style="width: 100%; margin-top:3mm; border-top: solid 1px #000;">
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
    </page>
</body>

</html>
