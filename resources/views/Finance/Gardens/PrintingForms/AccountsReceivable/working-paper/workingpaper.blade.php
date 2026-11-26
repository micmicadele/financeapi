<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Working Paper</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: 1px solid black;

            text-align: center;
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <table style="width: 100%;">
            <thead>
                <tr>
                    <th colspan="13">
                        <table style="font-size: 14px; width: 100%;">
                            <td>
                                <div style="font-weight: bold; text-transform: uppercase;">WORKING PAPER</div>
                                <div style="text-transform: uppercase;">
                                    {{ strtoupper(strtolower($header->branch_location)) }}
                                </div>
                                <div> <b>{{ $header->acctcode }} - {{ $header->account_name }}</b></div>
                                <div style="font-style: italic;">
                                    As of {{ strtoupper(strtolower(date('F Y', strtotime($header->cutoff)))) }}</div>
                            </td>
                        </table>
                    </th>
                </tr>

                <tr border="1" cellspacing='0' cellpadding='0'>
                    <th border="1" width="50mm" rowspan="2">
                        NAME
                    </th>
                    <th border="1" width="90mm" rowspan="2">
                        PARTICULARS
                    </th>
                    <th border="1" width="20mm" rowspan="2">
                        REFERENCE<br />DATE
                    </th>
                    <th border="1" width="20mm" rowspan="2">
                        REFERENCE<br />NUMBER
                    </th>
                    <th border="1" width="20mm" height="15" rowspan="2">
                        BEGINNING<br />BALANCE
                    </th>
                    <th border="1" height="15" colspan="2">
                        VOUCHER
                        REGISTER<br />BOOK
                    </th>
                    <th border="1" width="20mm" height="15" rowspan="2">
                        CASH RECEIPTS<br />JOURNAL
                    </th>
                    <th border="1" height="15" colspan="2">
                        JOURNAL
                        VOUCHER
                    </th>
                    <th border="1" height="15" colspan="2">
                        TOTAL BALANCE
                    </th>
                    <th border="1" width="20mm" height="15" rowspan="2">
                        ENDING<br />BALANCE
                    </th>
                </tr>

                <tr>
                    <th border="1" width="15mm" height="15">
                        DEBIT
                    </th>
                    <th border="1" width="15mm" height="15">
                        CREDIT
                    </th>
                    <th border="1" width="15mm" height="15">
                        DEBIT
                    </th>
                    <th border="1" width="15mm" height="15">
                        CREDIT
                    </th>
                    <th border="1" width="15mm" height="15">
                        DEBIT
                    </th>
                    <th border="1" width="15mm" height="15">
                        CREDIT
                    </th>
                </tr>

            </thead>

            @php
                $tempempname = '';
                $one_page = true;
                $total_beg_bal = 0;
                $total_debit_dv = 0;
                $total_credit_dv = 0;
                $total_credit_crj = 0;
                $total_debit_jv = 0;
                $total_credit_jv = 0;
                $total_debit_tbalance = 0;
                $total_credit_tbalance = 0;
                $total_end_bal = 0;
                $i = 0;
            @endphp

            <tbody>
                @foreach ($body as $row)
                    @php
                        $name = $row['ee_details']['disname'];
                    @endphp

                    @foreach ($row['merged_details'] as $col)
                        @php

                            $maxCharsPerLine = 51; // Adjust based on actual column width in characters
                            $linesForName = ceil(strlen(trim($name)) / 26);
                            $linesForParticulars = ceil(strlen(trim($col['particulars'])) / $maxCharsPerLine);
                            $i += $linesForName + $linesForParticulars;

                            $date = $col['refdates'];

                            if (isset($col['refdates']) && $col['refdates'] != null) {
                                $date = date(
                                    'm-d-Y',
                                    strtotime(str_replace(':AM', '', str_replace(':PM', '', $col['refdates']))),
                                );
                            } else {
                                $date = '';
                            }

                            $debit_tbalance = floatval(
                                $col['beginning_balance'] + $col['debit_dv'] + $col['debit_crj'] + $col['debit_jv'],
                            );
                            $credit_tbalance = floatval($col['credit_dv'] + $col['credit_crj'] + $col['credit_jv']);

                            $endbal = floatval($debit_tbalance - $credit_tbalance);

                            $total_beg_bal += floatval($col['beginning_balance']);
                            $total_debit_dv += floatval($col['debit_dv']);
                            $total_credit_dv += floatval($col['credit_dv']);
                            $total_credit_crj += floatval($col['credit_crj']);
                            $total_debit_jv += floatval($col['debit_jv']);
                            $total_credit_jv += floatval($col['credit_jv']);
                            $total_debit_tbalance += $debit_tbalance;
                            $total_credit_tbalance += $credit_tbalance;
                        @endphp @if ($debit_tbalance == 0 && $credit_tbalance == 0 && $col['beginning_balance'] > 0)
                            @php
                                $endbal = $col['beginning_balance'];
                            @endphp
                        @endif

                        @php
                            $total_end_bal += $endbal;
                        @endphp

                        <tr>
                            @if (trim($tempempname) !== trim($name))
                                <td style="padding-top:3mm;" width="50mm" align="left">{{ $i . ' - ' . $name }}</td>
                            @else
                                <td width="50mm" align="left">&nbsp;</td>
                            @endif
                            <td width="90mm" align="left"> {{ $col['particulars'] }} </td>
                            <td width="20mm" align="center"> {{ $date }}</td>
                            <td width="20mm" align="center"> {{ $col['refno'] }} </td>
                            <td width="20mm" align="right">
                                {{ $col['beginning_balance'] != 0 ? number_format($col['beginning_balance'], 2) : '' }}
                            </td>
                            <td width="15mm" align="right">
                                {{ $col['debit_dv'] != 0 ? number_format($col['debit_dv'], 2) : '' }}
                            </td>
                            <td width="15mm" align="right">
                                {{ $col['credit_dv'] != 0 ? number_format($col['credit_dv'], 2) : '' }}
                            </td>
                            <td width="20mm" align="right">
                                {{ $col['credit_crj'] != 0 ? number_format($col['credit_crj'], 2) : '' }}
                            </td>
                            <td width="15mm" align="right">
                                {{ $col['debit_jv'] != 0 ? number_format($col['debit_jv'], 2) : '' }}
                            </td>
                            <td width="15mm" align="right">
                                {{ $col['credit_jv'] != 0 ? number_format($col['credit_jv'], 2) : '' }}
                            </td>
                            <td width="15mm" align="right">
                                {{ $debit_tbalance != 0 ? number_format($debit_tbalance, 2) : '' }}
                            </td>
                            <td width="15mm" align="right">
                                {{ $credit_tbalance != 0 ? number_format($credit_tbalance, 2) : '' }}
                            </td>
                            <td width="20mm" align="right">{{ number_format($endbal, 2) }}</td>
                        </tr>
                        @php
                            $tempempname = $name;
                        @endphp
                    @endforeach
                @endforeach

                <tr style="border-top: 1px solid black;">
                    <td colspan="4" width="20mm" align="right"><b>TOTAL:</b></td>
                    <td width="20mm" align="right">
                        <b>{{ $total_beg_bal != 0 ? number_format($total_beg_bal, 2) : '' }}</b>
                    </td>
                    <td width="15mm" align="right">
                        <b>{{ $total_debit_dv != 0 ? number_format($total_debit_dv, 2) : '' }}</b>
                    </td>
                    <td width="15mm" align="right">
                        <b>{{ $total_credit_dv != 0 ? number_format($total_credit_dv, 2) : '' }}</b>
                    </td>
                    <td width="20mm" align="right">
                        <b>{{ $total_credit_crj != 0 ? number_format($total_credit_crj, 2) : '' }}</b>
                    </td>
                    <td width="15mm" align="right">
                        <b>{{ $total_debit_jv != 0 ? number_format($total_debit_jv, 2) : '' }}</b>
                    </td>
                    <td width="15mm" align="right">
                        <b>{{ $total_credit_jv != 0 ? number_format($total_credit_jv, 2) : '' }}</b>
                    </td>
                    <td width="15mm" align="right">
                        <b>{{ $total_debit_tbalance != 0 ? number_format($total_debit_tbalance, 2) : '' }}</b>
                    </td>
                    <td width="15mm" align="right">
                        <b>{{ $total_credit_tbalance != 0 ? number_format($total_credit_tbalance, 2) : '' }}</b>
                    </td>
                    <td width="20mm" align="right">
                        <b>{{ $total_end_bal != 0 ? number_format($total_end_bal, 2) : '' }}</b>
                    </td>
                </tr>
            </tbody>
            @endif
        </table>

        @include('Finance.components.page-footer', [
            'footer_details' => [
                'print_name' => 'Working Paper',
                'covered_period' => date('F Y', strtotime($header->cutoff)),
                'draft' => false,
            ],
        ])
    </page>
</body>

</html>
