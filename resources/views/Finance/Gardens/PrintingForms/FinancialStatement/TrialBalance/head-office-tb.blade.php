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

        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance.components.head-office-header-main',
            ['header' => $header]
        )

        @php
            // initialize
            $rowcounter = 0;
            $tbbdr = $tbbcr = $tebdr = $tebcr = $tcrjdr = $tcrjcr = $tcrbdr = $tcrbcr = $tsjdr = $tsjcr = $tvrbdr = $tvrbcr = $tjvdr = $tjvcr = $total_ebdr_inside = $total_ebcr_inside = 0;
            $total_data = count($body);
        @endphp

        <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">

            @foreach ($body as $row)
                @php
                    $c_bbdr = $row['bbdr'] != 0 ? number_format($row['bbdr'], 2) : '-';
                    $c_bbcr = $row['bbcr'] != 0 ? number_format($row['bbcr'], 2) : '-';
                    $c_crjdr = $row['crjdr'] != 0 ? number_format($row['crjdr'], 2) : '-';
                    $c_crjcr = $row['crjcr'] != 0 ? number_format($row['crjcr'], 2) : '-';
                    $c_crbdr = $row['crbdr'] != 0 ? number_format($row['crbdr'], 2) : '-';
                    $c_crbcr = $row['crbcr'] != 0 ? number_format($row['crbcr'], 2) : '-';
                    $c_sjdr = $row['sjdr'] != 0 ? number_format($row['sjdr'], 2) : '-';
                    $c_sjcr = $row['sjcr'] != 0 ? number_format($row['sjcr'], 2) : '-';
                    $c_vrbdr = $row['vrbdr'] != 0 ? number_format($row['vrbdr'], 2) : '-';
                    $c_vrbcr = $row['vrbcr'] != 0 ? number_format($row['vrbcr'], 2) : '-';
                    $c_jvdr = $row['jvdr'] != 0 ? number_format($row['jvdr'], 2) : '-';
                    $c_jvcr = $row['jvcr'] != 0 ? number_format($row['jvcr'], 2) : '-';
                    $c_ebdr = $row['ebdr'] != 0 ? number_format($row['ebdr'], 2) : '-';
                    $c_ebcr = $row['ebcr'] != 0 ? number_format($row['ebcr'], 2) : '-';

                    $acct_name_length = strlen($row['acctname']);

                    if ($acct_name_length > 30) {
                        $rowcounter += 2;
                    } else {
                        $rowcounter++;
                    }
                @endphp

                <tr>
                    <td width="40mm" height="8">
                        {{ $row['acctcode'] . '-' . $rowcounter }} <br /> {{ $row['acctname'] }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_bbdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_bbcr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_crjdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_crjcr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_crbdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_crbcr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_sjdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_sjcr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_vrbdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_vrbcr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_jvdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_jvcr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_ebdr }}
                    </td>
                    <td width="19mm" height="8" align="right">
                        {{ $c_ebcr }}
                    </td>
                </tr>

                @php
                    $tcrjdr += $row['crjdr'] ?? 0;
                    $tcrjcr += $row['crjcr'] ?? 0;
                    $tcrbdr += $row['crbdr'] ?? 0;
                    $tcrbcr += $row['crbcr'] ?? 0;
                    $tsjdr += $row['sjdr'] ?? 0;
                    $tsjcr += $row['sjcr'] ?? 0;
                    $tvrbdr += $row['vrbdr'] ?? 0;
                    $tvrbcr += $row['vrbcr'] ?? 0;
                    $tjvdr += $row['jvdr'] ?? 0;
                    $tjvcr += $row['jvcr'] ?? 0;

                    $tbbdr += $row['bbdr'] ?? 0;
                    $tbbcr += $row['bbcr'] ?? 0;
                    $tebdr += $row['ebdr'] ?? 0;
                    $tebcr += $row['ebcr'] ?? 0;
                @endphp

                @if ($rowcounter > 16 && $total_data != 16)
                    <tr>
                        <td colspan="15">
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td width="40mm">SUB-TOTAL</td>
                        <td width="19mm" align="right"> {{ $tbbdr ? number_format($tbbdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tbbcr ? number_format($tbbcr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tcrjdr ? number_format($tcrjdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tcrjcr ? number_format($tcrjcr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tcrbdr ? number_format($tcrbdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tcrbcr ? number_format($tcrbcr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tsjdr ? number_format($tsjdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tsjcr ? number_format($tsjcr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tvrbdr ? number_format($tvrbdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tvrbcr ? number_format($tvrbcr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tjvdr ? number_format($tjvdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tjvcr ? number_format($tjvcr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tebdr ? number_format($tebdr, 2) : '-' }} </td>
                        <td width="19mm" align="right"> {{ $tebcr ? number_format($tebcr, 2) : '-' }} </td>
                    </tr>
        </table>

        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance.components.head-office-page-cut',
            [
                'header' => $header,
            ]
        )

        @php
            $rowcounter = 0;
            $tbbdr = $tbbcr = $tebdr = $tebcr = $tcrjdr = $tcrjcr = $tcrbdr = $tcrbcr = $tsjdr = $tsjcr = $tvrbdr = $tvrbcr = $tjvdr = $tjvcr = $total_ebdr_inside = $total_ebcr_inside = 0;
        @endphp
        @endif
        @endforeach

        @php
            $total_ebdr_inside =
                ($total['total_bbdr'] ?? 0) +
                ($total['total_crjdr'] ?? 0) +
                ($total['total_crbdr'] ?? 0) +
                ($total['total_sjdr'] ?? 0) +
                ($total['total_vrbdr'] ?? 0) +
                ($total['total_jvdr'] ?? 0);

            $total_ebcr_inside =
                ($total['total_bbcr'] ?? 0) +
                ($total['total_crjcr'] ?? 0) +
                ($total['total_crbcr'] ?? 0) +
                ($total['total_sjcr'] ?? 0) +
                ($total['total_vrbcr'] ?? 0) +
                ($total['total_jvcr'] ?? 0);
        @endphp

        <tr>
            <td colspan="15">
                <hr />
            </td>
        </tr>
        <tr style="font-weight:800;">
            <td width="40mm">TOTAL</td>
            <td width="19mm" align="right">
                {{ $total[0]['total_bbdr'] != 0 ? number_format($total[0]['total_bbdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_bbcr'] != 0 ? number_format($total[0]['total_bbcr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_crjdr'] != 0 ? number_format($total[0]['total_crjdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_crjcr'] != 0 ? number_format($total[0]['total_crjcr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_crbdr'] != 0 ? number_format($total[0]['total_crbdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_crbcr'] != 0 ? number_format($total[0]['total_crbcr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_sjdr'] != 0 ? number_format($total[0]['total_sjdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_sjcr'] != 0 ? number_format($total[0]['total_sjcr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_vrbdr'] != 0 ? number_format($total[0]['total_vrbdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_vrbcr'] != 0 ? number_format($total[0]['total_vrbcr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_jvdr'] != 0 ? number_format($total[0]['total_jvdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_jvcr'] != 0 ? number_format($total[0]['total_jvcr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_ebdr'] != 0 ? number_format($total[0]['total_ebdr'], 2) : '-' }}
            </td>
            <td width="19mm" align="right">
                {{ $total[0]['total_ebcr'] != 0 ? number_format($total[0]['total_ebcr'], 2) : '-' }}
            </td>
        </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_details' => []])

    </page>
</body>

</html>
