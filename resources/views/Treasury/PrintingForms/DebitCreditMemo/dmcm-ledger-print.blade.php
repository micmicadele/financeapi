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

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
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
                <td><b>Loan Amount</b></td>
                <td>:</td>
                <td>{{ number_format($header->memo_amount, 2) }}</td>
            </tr>
            <tr>
                <td><b>Date</b></td>
                <td>:</td>
                <td>{{ $header->TransDate }}</td>
                <td><b>Monthly Due</b></td>
                <td>:</td>
                <td>{{ number_format($header->monthly_due, 2) }}</td>

            </tr>
            <tr>
                <td><b>Advance ID</b></td>
                <td>:</td>
                <td>{{ $header->AdvNumber }}</td>
            </tr>
            <tr>
                <td><b>Reference</b></td>
                <td>:</td>
                <td>{{ $header->reference }}</td>
            </tr>
        </table>
        <br>

        @include('Treasury.PrintingForms.DebitCreditMemo.components.dmcm-ledger-header')

        @php
            $counter = 0;
            $total = count($body) + count($advances);
        @endphp

        <table style="font-size:11px; margin-top:1px;" width="100%">
            <tbody>
                @foreach ($body as $item)
                    <tr>
                        <td width=100 height=8 align="center">{{ $item['FirstDueDate'] }}</td>
                        <td width=100 height=8 align="right">{{ number_format(floatval($item['monthly_due']), 2) }}
                        </td>
                        <td width=100 height=8 align="right">{{ number_format(floatval($item['memo_bal']), 2) }}</td>
                        <td width=150 height=8 align="center">{{ trim($item['ledger_remarks']) }}</td>
                    </tr>
                    @php
                        $counter += 1;
                    @endphp

                    @if ($counter >= 32)
                        @include('Treasury.PrintingForms.DebitCreditMemo.components.dmcm-ledger-cut')

                        @php
                            $counter = 0;
                        @endphp
                    @endif
                @endforeach

                @foreach ($advances as $rsAdv)
                    <tr>
                        <td width="100" align="center">{{ $rsAdv['DueDate'] }}</td>
                        <td width="100" align="right">{{ number_format($rsAdv['monthly_due'], 2) }}</td>
                        <td width="100" align="right">{{ number_format($rsAdv['memo_bal'], 2) }}</td>
                        <td width="150" align="center">{{ $rsAdv['ledger_remarks'] }}</td>
                    </tr>

                    @php
                        $counter += 1;
                    @endphp

                    @if ($counter >= 32)
                        @include('Treasury.PrintingForms.DebitCreditMemo.components.dmcm-ledger-cut')

                        @php
                            $counter = 0;
                        @endphp
                    @endif
                @endforeach
            </tbody>
        </table>

        @include('Finance.components.page-footer', [
            'footer_details' => [
                'print_name' => 'Revolving Fund Voucher',
                'covered_period' => date('F d, Y'),
                'draft' => false,
            ],
        ])

    </div>
</body>

</html>
