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

        @include('Finance.PrintingForms.FinancialStatement.TrialBalance.components.print1-header-main', [
            'header' => $header,
        ])

        @php
            // initialize
            $rowcounter = 0;

            $tRunBal = $tRunBalTriv = $tEndBal = $tTrivEndBal = $tdifflot = $tdiffplan = 0;
        @endphp

        <table cellspacing='0' cellpadding='0' style='font-size:9px;'>
            @foreach ($disarray as $row)
                <tr>
                    <td width='66' align='left'>{{ $row['acctcode'] }}</td>
                    <td width='172' align='left'>{{ $row['acctname'] }}</td>
                    <td width='62' align='right'>{{ number_format($row['gl_debit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['gl_credit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['sj_debit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['sj_credit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['crj_debit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['crj_credit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['dv_debit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['dv_credit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['chk_debit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['chk_credit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['jv_debit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['jv_credit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['tdebit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['tcredit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['tbdebit'], 2) }}</td>
                    <td width='62' align='right'>{{ number_format($row['tbcredit'], 2) }}</td>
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

        @include('Finance.components.page-footer', ['footer_remarks' => ''])

    </page>
</body>

</html>
