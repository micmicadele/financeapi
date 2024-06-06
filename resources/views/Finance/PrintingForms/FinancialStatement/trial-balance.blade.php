<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRIAL BALANCE</title>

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
            height: 20px;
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
                style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='position:absolute; width:328mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
                &nbsp;&nbsp;&nbsp;<b>TRIAL BALANCE</b></div>

            <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
                <img src='eg_icon.png' width=70 height=70 />
            </div>
            <br />
            <div style='position:absolute; width:150mm; height:5mm; left:260mm; top:11mm; font-size:11px;'>
                <b>{{ $header->brloc }}</b>
            </div>
            <div style='position:absolute; width:150mm; height:5mm; left:260mm; top:14mm; font-size:8px;'>
                {{ $header->address }}</div>

            <div style='position:absolute; width:100mm; height:5mm; left:260mm; top:18mm; font-size:12px;'>
                As of from
                {{ $header->date_from . ' to ' . $header->date_to }}</div>

            <div style='position:absolute; width:100mm; height:7mm; left:0mm; top:25mm;'>
                <table style='font-size:12px;'>
                    <tr>
                        <th width='238' height='8' rowspan='2' style='text-center' bgcolor='#C0C0C0'>
                            Accounting
                            Title</th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Beginning
                            Balance</th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Sales Journal
                        </th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Cash
                            Receipts<br />Journal</th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Voucher
                            Register<br />Book</th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Check
                            Register<br />Book</th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Journal
                            Voucher</th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Total Balance
                        </th>
                        <th height='8' colspan='2' style='text-center' bgcolor='#C0C0C0'>Ending
                            Balance</th>
                    </tr>

                    <tr>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit</th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Debit
                        </th>
                        <th width='62' height='8' style='text-center' bgcolor='#C0C0C0'>Credit
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        @php
            // initialize
            $rowcounter = 0;
            sort($arrsl);

            $tRunBal = $tRunBalTriv = $tEndBal = $tTrivEndBal = $tdifflot = $tdiffplan = 0;
        @endphp

        <table cellspacing='0' cellpadding='0' style='font-size:9px;'>
            @foreach ($disarray as $row)
                <tr>
                    <td width='66' align='left'>{{ $row[acctcode] }}</td>
                    <td width='172' align='left'>{{ $row[acctname] }}</td>
                    <td width='62' align='right'>{{ number_format($row[gl_debit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[gl_credit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[sj_debit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[sj_credit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[crj_debit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[crj_credit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[dv_debit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[dv_credit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[chk_debit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[chk_credit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[jv_debit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[jv_credit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[tdebit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[tcredit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[tbdebit], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row[tbcredit], 2) }}</td>
                </tr>
            @endforeach

            @php
                if ($tgl_debit == 0) {
                    $tgl_debit = '-';
                }
                if ($tgl_credit == 0) {
                    $tgl_credit = '-';
                }
                if ($tsj_debit == 0) {
                    $tsj_debit = '-';
                }
                if ($tsj_credit == 0) {
                    $tsj_credit = '-';
                }
                if ($tcrj_debit == 0) {
                    $tcrj_debit = '-';
                }
                if ($tcrj_credit == 0) {
                    $tcrj_credit = '-';
                }
                if ($tdv_debit == 0) {
                    $tdv_debit = '-';
                }
                if ($tdv_credit == 0) {
                    $tdv_credit = '-';
                }
                if ($tchk_debit == 0) {
                    $tchk_debit = '-';
                }
                if ($tchk_credit == 0) {
                    $tchk_credit = '-';
                }
                if ($tjv_debit == 0) {
                    $tjv_debit = '-';
                }
                if ($tjv_credit == 0) {
                    $tjv_credit = '-';
                }
                if ($ttdebit == 0) {
                    $ttdebit = '-';
                }
                if ($ttcredit == 0) {
                    $ttcredit = '-';
                }
                if ($ttbdebit == 0) {
                    $ttbdebit = '-';
                }
                if ($ttbcredit == 0) {
                    $ttbcredit = '-';
                }
            @endphp

            <tr>
                <td colspan='18'>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan=2><b>TOTAL:</b></td>
                <td width='62' align='right'><b>{{ number_format($tgl_debit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tgl_credit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tsj_debit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tsj_credit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tcrj_debit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tcrj_credit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tdv_debit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tdv_credit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tchk_debit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tchk_credit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tjv_debit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($tjv_credit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($ttdebit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($ttcredit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($ttbdebit, 2) }}</b></td>
                <td width='62' align='right'><b>{{ number_format($ttbcredit, 2) }}</b></td>
            </tr>
        </table>

        <footer>
            <table style="width:343mm; border-top: solid 1px #000;">
                <tr>
                    <td style="text-align: left; width: 50%; font-size:9px;">
                        <b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style="text-align: right; width: 50%; font-size:9px;">
                        {{-- <strong class="page-number"></strong> --}}
                    </td>
                </tr>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
