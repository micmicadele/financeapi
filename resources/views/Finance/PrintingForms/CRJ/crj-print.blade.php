<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPTS JOURNAL</title>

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

    @php
        // initialize
        $acde = [];
    @endphp
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
            </div>
            <div
                style="text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
                &nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b>
            </div>
            <div style="position:absolute; width:80mm; height:12mm; left:2mm; top:8mm;">
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div
                style="position:absolute; width:80mm; height:5mm; text-align:left; right:0mm; top:11mm; font-size:12px;">
                <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
                <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
            </div>

            <div style='position:absolute; width:100mm; height:5mm; left:0mm; top:24mm; font-size:12px;'>
                <b>{{ $mother_key }}</b>
            </div>

            <div
                style="position:absolute; width:80mm; height:5mm; text-align:left; right:0mm; top:21mm; font-size:12px;">
                <b>{{ $header['period_covered'] }}</b>
            </div>

            <div style="position:absolute; width:255mm; left:0mm; top:30mm; height:7mm; font-size:11px;">

                <table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>
                    <tr style='background-color:#00f; color:#fff; font-size:15px; font-weight:800; text-align:center;'>
                        <td width=60>OR Date</td>
                        <td width=60>OR No.</td>
                        <td width=80>Contract No.</td>
                        <td width=60>Pay For</td>
                        <td width=80>Principal</td>
                        <td width=80>Interest</td>
                        <td width=10>&nbsp;</td>
                        <td width=90>Acct Code</td>
                        <td width=80>Debit</td>
                        <td width=80>Credit</td>
                        <td width=60>EVAT</td>
                    </tr>
                </table>

            </div>
        </header>

        @if (trim($row['orsrc']) == $dis_source)
            @php
                $rowcounter++;
                $dis_acde = trim($row['acctcode']);
                $dis_evat = 0;

                if (trim($row['orstatus']) == 'CANCELLED') {
                    $contnumprint = $row['orstatus'];
                } else {
                    $contnumprint = $row['contnum'];
                }

                $modulo = $rowcounter % 2;
            @endphp

            @if ($modulo == 0)
                <tr style='background-color:#ddd;'>
                @else
                <tr style='background-color:#fff;'>
            @endif

            @php
                $arr_intvat = explode('<br>', $row['intvat']);
                $arr_sunvat = explode('<br>', $row['sunvat']);
            @endphp

            @foreach ($arr_intvat as $x1)
                @php
                    $dis_evat += round(floatval(str_replace(',', '', $x1)), 2);
                    $grandevat += round(floatval(str_replace(',', '', $x1)), 2);
                @endphp
            @endforeach

            @foreach ($arr_sunvat as $x1)
                @php
                    $dis_evat += round(floatval(str_replace(',', '', $x1)), 2);
                    $grandevat += round(floatval(str_replace(',', '', $x1)), 2);
                @endphp
            @endforeach

            @php
                if ($dis_evat == 0) {
                    $myevat = '-';
                } else {
                    $myevat = number_format($dis_evat, 2);
                }
            @endphp


            <td width=60 valign='top' align='center'>{{ $row['ordate'] }}</td>
            <td width=60 valign='top' align='center'>{{ $row['ornum'] }}</td>
            <td width=80 valign='top' align='center'>{{ $contnumprint }}</td>
            <td width=60 valign='top'>{{ $row['paytype'] }}</td>
            <td width=80 valign='top' align='right'>{{ $row['principal'] }}</td>
            <td width=80 valign='top' align='right'>{{ $row['interest'] }}</td>
            <td width=10>&nbsp;</td>
            <td width=90 valign='top'>{{ $row['acctcode'] }}</td>
            <td width=80 valign='top' align='right'>{{ $row['debit'] }}</td>
            <td width=80 valign='top' align='right'>{{ $row['credit'] }}</td>
            <td width=60 valign='top' align='right'>{{ $myevat }}</td>
            </tr>
            <tr>
                <td colspan=11>&nbsp;</td>
            </tr>

            @php
                $disprin = explode('<br>', $row['principal']);
                $disinte = explode('<br>', $row['interest']);
                $disdr1 = explode('<br>', $row['debit']);
                $discr1 = explode('<br>', $row['credit']);
            @endphp

            @foreach ($disprin as $x1)
                @php
                    $totalprincipal += round(floatval(str_replace(',', '', $x1)), 2);
                    $detailpri += round(floatval(str_replace(',', '', $x1)), 2);
                    $grandcr += round(floatval(str_replace(',', '', $x1)), 2);
                @endphp
            @endforeach

            @foreach ($disinte as $x1)
                @php
                    $totalinterest += round(floatval(str_replace(',', '', $x1)), 2);
                    $detailint += round(floatval(str_replace(',', '', $x1)), 2);
                    $grandcr += round(floatval(str_replace(',', '', $x1)), 2);
                @endphp
            @endforeach

            @foreach ($disdr1 as $x1)
                @php
                    $detaildr += round(floatval(str_replace(',', '', $x1)), 2);
                    $granddr += round(floatval(str_replace(',', '', $x1)), 2);
                @endphp
            @endforeach

            @foreach ($discr1 as $x1)
                @php
                    $detailcr += round(floatval(str_replace(',', '', $x1)), 2);
                    $grandcr += round(floatval(str_replace(',', '', $x1)), 2);
                @endphp
            @endforeach

        @endif
        <tr>
            <td colspan=4>&nbsp;</td>
            <td colspan=7>
                <hr />
            </td>
        </tr>
        <tr>
            <td colspan=4 align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
            <td align='right'><b>{{ number_format($detailpri, 2) }}</b></td>
            <td align='right'><b>{{ number_format($detailint, 2) }}</b></td>
            <td colspan=2>&nbsp;</td>
            <td align='right'><b>{{ number_format($detaildr, 2) }}</b></td>
            <td align='right'><b>{{ number_format($detailcr, 2) }}</b></td>
            <td align='right'><b>{{ number_format($grandevat, 2) }}</b></td>
        </tr>
        </table>

        {{-- break --}}
        {{-- header --}}
        {{-- footer --}}
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>
            <tr>
                <td colspan=4>
                    <font style='font-size:10px;'><b>COMPLETE LIST</b></font>
                </td>
            </tr>
            <tr>
                <td colspan=2>
                    <font style='font-size:15px;'><b>BOOK ENTRIES</b></font>
                </td>
                <td colspan=2 align='right'>
                    <font style='font-size:10px;'><b>OR SOURCE: $dis_srcname</b></font>
                </td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:15px; font-weight:800; text-align:center;'>
                <td width=90>ACCOUNT CODE</td>
                <td width=430>ACCOUNT TITLE</td>
                <td width=100>DEBIT</td>
                <td width=100>CREDIT</td>
            </tr>
            <tr>
                <td colspan=4>&nbsp;</td>
            </tr>

            @foreach ($newcoa as &$discoa)
                @php
                    $discoa['debit'] = 0;
                    $discoa['credit'] = 0;
                @endphp
            @endforeach

            @php
                $sumtotalprin = 0;
                $sumtotalinte = 0;
                $sumtotalvat = 0;
                $sumtotaldr = 0;
                $sumtotalcr = 0;
            @endphp

            @foreach ($crjdata as $suma)
                @if (trim($suma['orsrc']) == $dis_source)
                    @php
                        $disprin = explode('<br>', $suma['principal']);
                        $disinte = explode('<br>', $suma['interest']);
                        $disac1 = explode('<br>', $suma['acctcode']);
                        $disdr1 = explode('<br>', $suma['debit']);
                        $discr1 = explode('<br>', $suma['credit']);

                        $disintvat = explode('<br>', $suma['intvat']);
                        $dissunvat = explode('<br>', $suma['sunvat']);
                    @endphp

                    @foreach ($disprin as $x1)
                        @php
                            $sumtotalprin += round(floatval(str_replace(',', '', $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @foreach ($disinte as $x1)
                        @php
                            $sumtotalinte += round(floatval(str_replace(',', '', $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @foreach ($disintvat as $x1)
                        @php
                            $sumtotalinte -= round(floatval(str_replace(',', '', $x1)), 2);
                            $sumtotalvat += round(floatval(str_replace(',', '', $x1)), 2);
                        @endphp
                    @endforeach

                    @for ($h = 0; $h < count($disac1); $h++)
                        @php
                            $suma_acde = trim($disac1[$h]);
                            $suma_dr = round(floatval(str_replace(',', '', $disdr1[$h])), 2);
                            $suma_cr = round(floatval(str_replace(',', '', $discr1[$h])), 2);
                            $suma_vat = round(floatval(str_replace(',', '', $dissunvat[$h])), 2);
                            $sumtotalcr += $suma_cr;
                            $sumtotaldr += $suma_dr;

                            $suma_cr -= $suma_vat;
                            $sumtotalvat += $suma_vat;
                        @endphp

                        @foreach ($newcoa as &$nc)
                            @php
                                $comp_acde = trim($nc['acctcode']);
                            @endphp

                            @if ($comp_acde == $suma_acde)
                                @php
                                    $newdr = round(floatval(str_replace(',', '', $nc['debit'])), 2) + $suma_dr;
                                    $newcr = round(floatval(str_replace(',', '', $nc['credit'])), 2) + $suma_cr;
                                    $nc['debit'] = $newdr;
                                    $nc['credit'] = $newcr;
                                    break;
                                @endphp
                            @endif
                        @endforeach
                    @endfor
                @endif
            @endforeach

            @foreach ($newcoa as &$nc)
                @php
                    $comp_acde = trim($nc['acctcode']);
                    if ($comp_acde == '200 500-01') {
                        $nc['credit'] = $sumtotalvat;
                    }
                    if ($comp_acde == '100 200-01') {
                        $nc['credit'] = $sumtotalprin;
                    }
                    if ($comp_acde == '400 200-01') {
                        $nc['credit'] = $sumtotalinte;
                    }
                @endphp
            @endforeach

            @foreach ($newcoa as $row)
                @php
                    $acctcode = $row['acctcode'];
                    $acctname = $row['acctname'];
                    $debit = round(floatval($row['debit']), 2);
                    $credit = round(floatval($row['credit']), 2);

                    if ($debit == 0) {
                        $pdr = '';
                    } else {
                        $pdr = number_format($debit, 2);
                    }
                    if ($credit == 0) {
                        $pcr = '';
                    } else {
                        $pcr = number_format($credit, 2);
                    }
                @endphp

                @if ($pdr != '' || $pcr != '')
                    <tr>
                        <td width=90>$acctcode</td>
                        <td width=430>$acctname</td>
                        <td width=100 align='right'>$pdr</td>
                        <td width=100 align='right'>$pcr</td>
                    </tr>
                @endif
            @endforeach

            <tr>
                <td colspan=2>&nbsp;</td>
                <td colspan=2>
                    <hr />
                </td>
            </tr>
            <tr>
                <td colspan=2 align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                <td align='right'><b>{{ number_format($sumtotaldr, 2) }}</b></td>
                <td align='right'><b>{{ number_format($sumtotalcr, 2) }}</b></td>
            </tr>
        </table>

        @if ($mybr == '001')
            {{-- header --}}
            {{-- footer --}}

            <table border=0 cellspacing=0 cellpadding=0 style='font-size:9px; font-weight:600;'>

                @php
                    $sql = "SELECT DISTINCT fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaid, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear FROM fin_tbl_crjlot_detail LEFT OUTER JOIN fin_tbl_crjhead ON fin_tbl_crjlot_detail.headuid = fin_tbl_crjhead.uid WHERE (fin_tbl_crjhead.brcode = '$brcode') AND (fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2') ORDER BY fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear";
                    $rs = $dbcon->execute($sql);

                    $prevorsrc = '';
                    $prevareaid = '';
                    $header = $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                @endphp

                @foreach ($rs as $row)
                    @php
                        $orsrc = trim($row['orsource']);
                    @endphp

                    @if ($orsrc == $dis_source)
                        @php
                            $areaid = trim($row['areaid']);
                            $areaname = trim($row['areaname']);
                            $contyear = $row['contractyear'];
                            $gpr = 0.5;
                            $devcost = 3000;
                            $disc = $cashlot = $cash = $fp = $dp = $inst = 0;
                        @endphp

                        @if ($header > 0)
                            @if ($prevareaid != $areaid)
                                <tr>
                                    <td colspan=13>
                                        <hr />
                                    </td>
                                </tr>
                                <tr>
                                    <td width=40><b style='font-size:8px;'>SUB-TOTAL</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col11, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col21, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col31, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col41, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col51, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col61, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col71, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col91, 2) }}</b></td>
                                    <td width=40 align='right'><b>{{ number_format($colx1, 2) }}</b></td>
                                    <td width=62 align='right'><b>{{ number_format($col81, 2) }}</b></td>
                                    <td width=40>&nbsp;</td>
                                    <td align='right' width=62><b>{{ number_format($col101, 2) }}</b></td>
                                </tr>
                                <tr>
                                    <td colspan=13><br /></td>
                                </tr>

                                @php
                                    $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                                @endphp
                            @endif
                        @endif

                        @if ($prevareaid != $areaid)
                            @php
                                $prevareaid = $areaid;
                                if ($prevorsrc != $orsrc) {
                                    $prevorsrc = $orsrc;
                                }
                            @endphp
                            <tr>
                                <td colspan=13><br />{{ $orsrc - $areaname }}</td>
                            </tr>
                        @endif
                    @endif
                @endforeach
        @endif


    </page>

</body>

</html>
