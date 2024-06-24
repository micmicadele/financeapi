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
            'Finance.PrintingForms.FinancialStatement.TrialBalance.components.trial-balance-header-main',
            ['header' => $header]
        )

        @php
            // initialize
            $rowcounter = 0;
            $tbbdr = $tbbcr = $tebdr = $tebcr = $tcrjdr = $tcrjcr = $tcrbdr = $tcrbcr = $tsjdr = $tsjcr = $tvrbdr = $tvrbcr = $tjvdr = $tjvcr = $total_ebdr_inside = $total_ebcr_inside = 0;
            $total_data = count($disarray);
        @endphp

        <table cellspacing='0' cellpadding='0' style='font-size:9px;'>
            @foreach ($disarray as $row)
                @php
                    $c_bbdr = $row['bbdr'] == 0 ? '-' : number_format($row['bbdr']);
                    $c_bbcr = $row['bbcr'] == 0 ? '-' : number_format($row['bbcr']);
                    $c_crjdr = $row['crjdr'] == 0 ? '-' : number_format($row['crjdr']);
                    $c_crjcr = $row['crjcr'] == 0 ? '-' : number_format($row['crjcr']);
                    $c_crbdr = $row['crbdr'] == 0 ? '-' : number_format($row['crbdr']);
                    $c_crbcr = $row['crbcr'] == 0 ? '-' : number_format($row['crbcr']);
                    $c_sjdr = $row['sjdr'] == 0 ? '-' : number_format($row['sjdr']);
                    $c_sjcr = $row['sjcr'] == 0 ? '-' : number_format($row['sjcr']);
                    $c_vrbdr = $row['vrbdr'] == 0 ? '-' : number_format($row['vrbdr']);
                    $c_vrbcr = $row['vrbcr'] == 0 ? '-' : number_format($row['vrbcr']);
                    $c_jvdr = $row['jvdr'] == 0 ? '-' : number_format($row['jvdr']);
                    $c_jvcr = $row['jvcr'] == 0 ? '-' : number_format($row['jvcr']);
                    $c_ebdr = $row['ebdr'] == 0 ? '-' : number_format($row['ebdr']);
                    $c_ebcr = $row['ebcr'] == 0 ? '-' : number_format($row['ebcr']);
                @endphp
                <tr>
                    <td style="border-bottom:1px solid #eee;">
                        {{ $row['acctcode'] }} <br /> {{ $row['acctname'] }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_bbdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_bbcr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_crjdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_crjcr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_crbdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_crbcr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_sjdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_sjcr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_vrbdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_vrbcr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_jvdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_jvcr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_ebdr }}
                    </td>
                    <td style="border-bottom:1px solid #eee;" width="100" align="right">
                        {{ $c_ebcr }}
                    </td>
                </tr>

                @php
                    $tcrjdr += $row['crjdr'];
                    $tcrjcr += $row['crjcr'];
                    $tcrbdr += $row['crbdr'];
                    $tcrbcr += $row['crbcr'];
                    $tsjdr += $row['sjdr'];
                    $tsjcr += $row['sjcr'];
                    $tvrbdr += $row['vrbdr'];
                    $tvrbcr += $row['vrbcr'];
                    $tjvdr += $row['jvdr'];
                    $tjvcr += $row['jvcr'];

                    $tbbdr += $row['bbdr'];
                    $tbbcr += $row['bbcr'];
                    $tebdr += $row['ebdr'];
                    $tebcr += $row['ebcr'];

                    $rowcounter++;
                @endphp

                @if ($rowcounter > 26 && $total_data != 26)
                    <tr>
                        <td colspan=15>
                            <hr />
                        </td>
                    </tr>
                    <tr style="font-size:10px; font-weight:800;">
                        <td width="250">SUB-TOTAL</td>
                        <td width="100" align="right"> {{ number_format($tbbdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tbbcr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tcrjdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tcrjcr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tcrbdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tcrbcr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tsjdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tsjcr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tvrbdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tvrbcr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tjvdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tjvcr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tebdr, 2) }} </td>
                        <td width="100" align="right"> {{ number_format($tebcr, 2) }} </td>
                    </tr>
        </table>

        @include(
            'Finance.PrintingForms.FinancialStatement.TrialBalance.components.trial-balance-header-main',
            ['header' => $header]
        )
        @php
            $rowcounter = 0;
            $tbbdr = $tbbcr = $tebdr = $tebcr = $tcrjdr = $tcrjcr = $tcrbdr = $tcrbcr = $tsjdr = $tsjcr = $tvrbdr = $tvrbcr = $tjvdr = $tjvcr = $total_ebdr_inside = $total_ebcr_inside = 0;
        @endphp
        @endif
        @endforeach

        @php
            $total_ebdr_inside = $total_bbdr + $total_crjdr + $total_crbdr + $total_sjdr + $total_vrbdr + $total_jvdr;
            $total_ebcr_inside = $total_bbcr + $total_crjcr + $total_crbcr + $total_sjcr + $total_vrbcr + $total_jvcr;
        @endphp

        <tr>
            <td colspan=15>
                <hr />
            </td>
        </tr>
        <tr style="font-size:10px; font-weight:800;">
            <td width="250">TOTAL</td>
            <td width="100" align="right">{{ number_format($total_bbdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_bbcr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_crjdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_crjcr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_crbdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_crbcr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_sjdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_sjcr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_vrbdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_vrbcr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_jvdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_jvcr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_ebdr, 2) }}</td>
            <td width="100" align="right">{{ number_format($total_ebcr, 2) }}</td>
        </tr>
        </table>

        @include('Finance.components.page-footer', ['footer_remarks' => ''])

    </page>
</body>

</html>
