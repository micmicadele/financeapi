<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Working Paper</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style="position:absolute; width:15mm; height:9mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
            </div>
            <div
                style="text-align:center;position:absolute; width:328mm; height:9mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;">
                &nbsp;&nbsp;&nbsp;<b>WORKING PAPER</b>
            </div>
            <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:6mm;">
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div
                style="position:absolute; width:80mm; height:5mm; text-align:left; right:0mm; top:11mm; font-size:10px;">
                <b>{{ strtoupper($header->branch_location) }}</b>
            </div>
            <div
                style="position:absolute; width:80mm; height:5mm; text-align:left; right:0mm; top:14mm; font-size:8px;">
                {{ strtoupper($header->branch_address) }}
            </div>

            <div style="position:absolute; left:5mm; top:26mm; font-size:11px">
                <b>{{ $header->acctcode }} - {{ $header->account_name }}</b>
            </div>
            <div style="position:absolute; left:5mm; top:30mm; font-size:11px">
                <b>As of {{ $header->cutoff }}</b>
            </div>

            <div style="position:absolute; width:328mm; height:7mm; left:0mm; top:36mm;">

                <table border="1" style="font-size:11px;">
                    <tr>
                        <th width="150" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Name</th>
                        <th width="212" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Particulars
                        </th>
                        <th width="65" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Reference<br />Date
                        </th>
                        <th width="65" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Reference<br />Number</th>
                        <th width="50" height="15" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Beginning<br />Balance</th>
                        <th height="15" colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Voucher
                            Register<br />Book</th>
                        <th width="50" height="15" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Cash Receipts<br />Journal</th>
                        <th height="15" colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Journal
                            Voucher</th>
                        <th height="15" colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Total Balance
                        </th>
                        <th width="50" height="15" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                            Ending<br />Balance</th>
                    </tr>

                    <tr>
                        <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Debit</th>
                        <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Credit</th>
                        <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Debit</th>
                        <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Credit
                        </th>
                        <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                            Debit
                        </th>
                        <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">Credit
                        </th>
                    </tr>
                </table>
            </div>
        </header>





        <table style="font-size:9px; position:relative; width:328mm; height:7mm; left:0mm; top:38mm;">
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

            @foreach ($body as $row)
                @php
                    $name = $row['ee_details']['disname'];
                @endphp
                @foreach ($row['merged_details'] as $col)
                    @php
                        $i += 1;
                        $date = $col['refdates'];
                        $dateTime = DateTime::createFromFormat('Y-m-d', $date);
                        $formattedDate = $dateTime->format('m-d-Y');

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
                    @endphp
                    @if ($debit_tbalance == 0 && $credit_tbalance == 0 && $col['beginning_balance'] > 0)
                        @php
                            $endbal = $col['beginning_balance'];
                        @endphp
                    @endif
                    @php
                        $total_end_bal += $endbal;
                    @endphp
                    <tr>
                        @if (trim($tempempname) !== trim($name))
                            <td style="padding-top:3mm;" width="150" align="left">{{ $name }}</td>
                        @else
                            <td width="150" align="left">&nbsp;</td>
                        @endif
                        <td width="212" align="left"> {{ $col['particulars'] }} </td>
                        <td width="65" align="center"> {{ $formattedDate }}</td>
                        <td width="65" align="center"> {{ $col['refno'] }} </td>
                        <td width="50" align="right">
                            {{ $col['beginning_balance'] != 0 ? number_format($col['beginning_balance'], 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $col['debit_dv'] != 0 ? number_format($col['debit_dv'], 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $col['credit_dv'] != 0 ? number_format($col['credit_dv'], 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $col['credit_crj'] != 0 ? number_format($col['credit_crj'], 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $col['debit_jv'] != 0 ? number_format($col['debit_jv'], 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $col['credit_jv'] != 0 ? number_format($col['credit_jv'], 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $debit_tbalance != 0 ? number_format($debit_tbalance, 2) : '' }}
                        </td>
                        <td width="50" align="right">
                            {{ $credit_tbalance != 0 ? number_format($credit_tbalance, 2) : '' }}
                        </td>
                        <td width="50" align="right">{{ number_format($endbal, 2) }}</td>
                    </tr>
                    @php
                        $tempempname = $name;
                    @endphp
                @endforeach
                @if ($i >= 16)
                    @php
                        $i = 0;
                        $one_page = false;
                    @endphp
        </table>

        {{-- footer --}}
        <div style="bottom:0mm; position:fixed; height:6mm; width:340mm;">
            <table style="width: 100%; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;"><b>Runs date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td style="text-align: right; width: 50%; font-size:9px;"><strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </div>

        <div style="page-break-after: always; "></div>

        <table style="left:0mm; top:0mm; font-size:9px; position:relative; width:328mm; height:7mm;">
            <tr>
                <th width="150" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Name</th>
                <th width="212" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Particulars
                </th>
                <th width="65" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Reference<br />Date
                </th>
                <th width="65" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Reference<br />Number</th>
                <th width="50" height="15" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Beginning<br />Balance</th>
                <th height="15" colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Voucher
                    Register<br />Book</th>
                <th width="50" height="15" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Cash Receipts<br />Journal</th>
                <th height="15" colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Journal
                    Voucher</th>
                <th height="15" colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Total Balance
                </th>
                <th width="50" height="15" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                    Ending<br />Balance</th>
            </tr>

            <tr>
                <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                    Debit</th>
                <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                    Credit</th>
                <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                    Debit</th>
                <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                    Credit
                </th>
                <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">
                    Debit
                </th>
                <th width="50" height="15" style="text-align:center" bgcolor="#C0C0C0">Credit
                </th>
            </tr>
            @endif
            @endforeach
        </table>


        @if ($one_page == false)
            <table style="left:0mm; top:0mm; font-size:9px; position:relative; width:340mm; height:7mm;">
            @else
                <table style="left:0mm; top:39mm; font-size:9px; position:relative; width:340mm; height:7mm;">
        @endif

        @if (count($body) > 0)
            <tr>
                <td colspan="13">
                    <hr  style=" position: relative;
                    border: none;
                    height: 3px;
                    background: black;"/>
                </td>
            </tr>
            <tr>
                <td colspan="4" align="right"><b>TOTAL:</b></td>
                <td width="50" align="right">
                    <b>{{ $total_beg_bal != 0 ? number_format($total_beg_bal, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_debit_dv != 0 ? number_format($total_debit_dv, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_credit_dv != 0 ? number_format($total_credit_dv, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_credit_crj != 0 ? number_format($total_credit_crj, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_debit_jv != 0 ? number_format($total_debit_jv, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_credit_jv != 0 ? number_format($total_credit_jv, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_debit_tbalance != 0 ? number_format($total_debit_tbalance, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_credit_tbalance != 0 ? number_format($total_credit_tbalance, 2) : '' }}</b>
                </td>
                <td width="50" align="right">
                    <b>{{ $total_end_bal != 0 ? number_format($total_end_bal, 2) : '' }}</b>
                </td>
            </tr>
        @endif
        </table>


        <footer>
            <table style="width:340mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>

    </page>
</body>

</html>
