<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ strtoupper($header->memoType) }} MEMO LEDGER</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <style>
        @page {
            margin: 15px 25px;
        }

        body {
            font-size: 12px;
        }

        .header-title {
            font-weight: bold;
            text-transform: uppercase;
        }

        .branch-info {
            text-transform: uppercase;
            font-weight: bold;
        }

        .section-title {
            font-weight: bold;
        }

        .table th,
        .table td {
            vertical-align: middle !important;
        }

        .bordered-table th,
        .bordered-table td {
            border: 1px solid #333;
        }

        .bordered-table th {
            background: #C0C0C0;
            color: #000;
        }
    </style>
</head>

<body>
    <div style="width:100%;">
        <table style="width:100%;">
            <tr>
                <td colspan="2" class="header-title">{{ strtoupper($header->memoType) }} MEMO LEDGER</td>
            </tr>
            <tr>
                <td colspan="2"><img src="eg.png" height="50" /></td>
            </tr>
            <tr>
                <td style="width:75%">
                    <div class="branch-info">{{ trim($header->branch->BusName) }}</div>
                    <div style="text-transform:uppercase;">{{ trim($header->branch->BrAddress) }}</div>
                </td>
                <td><b>NO. {{ trim($header->dmcm_no) }}</b></td>
            </tr>
        </table>
        <table style="width:100%; font-size:11px; margin-top:10px;">
            <tr>
                <td width="20%  "><b>Name</b></td>
                <td width="5%">:</td>
                <td>{{ $header->empname }}</td>
            </tr>
            <tr>
                <td><b>Div/Dept</b></td>
                <td>:</td>
                <td>{{ $header->division }}/{{ $header->department }}</td>
            </tr>
            <tr>
                <td><b>ID No.</b></td>
                <td>:</td>
                <td>{{ $header->empid }}</td>
            </tr>
        </table>
        <hr>
        <div class="section-title">MEMO DETAILS</div>
        <table style="width:100%; font-size:11px;">
            <tr>
                <td><b>Type</b></td>
                <td>:</td>
                <td>{{ $header->particular }}</td>
                <td><b>Date</b></td>
                <td>:</td>
                <td>{{ $header->TransDate }}</td>
            </tr>
            <tr>
                <td><b>Loan Amount</b></td>
                <td>:</td>
                <td>{{ number_format($header->memo_amount, 2) }}</td>
                <td><b>Monthly Due</b></td>
                <td>:</td>
                <td>{{ number_format($header->monthly_due, 2) }}</td>
            </tr>
            <tr>
                <td><b>Advance ID</b></td>
                <td>:</td>
                <td>{{ $header->AdvNumber }}</td>
                <td><b>Reference</b></td>
                <td>:</td>
                <td>{{ $header->reference }}</td>
            </tr>
        </table>
        <br>
        <table class="table bordered-table" style="font-size:11px;">
            <thead>
                <tr>
                    <th width="100">Payment Date(s)</th>
                    <th width="100">Payment Amount</th>
                    <th width="100">Balance</th>
                    <th width="150">Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($body as $item)
                    <tr>
                        <td align="center">{{ $item['FirstDueDate'] }}</td>
                        <td align="right">{{ number_format(floatval($item['monthly_due']), 2) }}</td>
                        <td align="right">{{ number_format(floatval($item['memo_bal']), 2) }}</td>
                        <td align="center">{{ trim($item['ledger_remarks']) }}</td>
                    </tr>
                @endforeach
                @php $bal = isset($body[0]['memo_bal']) ? floatval($body[0]['memo_bal']) : 0; @endphp
                @foreach ($advances as $rsAdv)
                    @php
                        $DueDate = date('M Y', strtotime(trim($rsAdv->pmonth) . ' ' . trim($rsAdv->pyear)));
                        $monthly_due = floatval($rsAdv->advdue);
                        $bal -= $monthly_due;
                        $remarks = trim($rsAdv->RefName) . '#' . trim($rsAdv->RefNumber) . ' ' . trim($rsAdv->Remarks);
                    @endphp
                    <tr>
                        <td align="center">{{ $DueDate }}</td>
                        <td align="right">{{ number_format($monthly_due, 2) }}</td>
                        <td align="right">{{ number_format($bal, 2) }}</td>
                        <td align="center">{{ $remarks }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>

</html>
