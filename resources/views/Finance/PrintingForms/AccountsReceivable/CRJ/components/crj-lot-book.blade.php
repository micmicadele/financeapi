<div style="page-break-after:always;"></div>

<header>
    <div
        style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
    </div>
    <div
        style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
        <b>CASH RECEIPTS JOURNAL</b>
    </div>
    <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
        <img src='../../images/eglogo.png' width=250 height=70 />
    </div>
    <br />
    <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'>
        <b>{{ $brname }}</b>
    </div>
    <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>{{ $braddr }}
    </div>

    <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>
        For the period
        {{ date('m/d/Y', strtotime($date1)) }} to {{ date('m/d/Y', strtotime($date2)) }}</div>
</header>

<table border=0 cellspacing=0 cellpadding=0 style='font-size:12px; font-weight:600;'>
    <tr>
        <td colspan=4>
            <font style='font-size:10px;'><b>ORIGINAL LOTS</b></font>
        </td>
    </tr>
    <tr>
        <td colspan=2>
            <font style='font-size:15px;'><b>BOOK ENTRIES</b></font>
        </td>
        <td colspan=2 align='right'>
            <font style='font-size:10px;'><b>OR SOURCE: $dis_srcname [ $dis_source ]</b></font>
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
        $sumtotal_crypt = 0;
        $sumtotal_epi_crypt = 0;
        $sumtotal_entomb = 0;
        $sumtotal_icrypt = 0;
        $sumtotal_epi_icrypt = 0;
        $sumtotal_ientomb = 0;
        $sumtotalprin = 0;
        $sumtotalinte = 0;
        $sumtotalvat = 0;
        $sumtotaldr = 0;
        $sumtotalcr = 0;
    @endphp

    @foreach ($crjdata as $suma)
        @if (trim($suma['orsrc']) == $dis_source)
            @php
                $dis_ltype = trim($suma['ltype']); //09192018
                $disprin = explode('<br>', $suma['principal']);
                $disinte = explode('<br>', $suma['interest']);
                $disac1 = explode('<br>', $suma['acctcode']);
                $disdr1 = explode('<br>', $suma['debit']);
                $discr1 = explode('<br>', $suma['credit']);

                $disintvat = explode('<br>', $suma['intvat']);
                $dissunvat = explode('<br>', $suma['sunvat']);
            @endphp
        @endif

        @foreach ($disprin as $x1)
            @php
                if ($dis_ltype == 'lot') {
                    $sumtotalprin += round(floatval(str_replace(',', '', $x1)), 2);
                } //09192018
                if ($dis_ltype == 'crypt') {
                    $sumtotal_crypt += round(floatval(str_replace(',', '', $x1)), 2);
                }
                if ($dis_ltype == 'epi') {
                    $sumtotal_epi_crypt += round(floatval(str_replace(',', '', $x1)), 2);
                }
                if ($dis_ltype == 'entombment') {
                    $sumtotalprin += round(floatval(str_replace(',', '', $x1)), 2);
                }
                $sumtotalcr += round(floatval(str_replace(',', '', $x1)), 2);
            @endphp
        @endforeach

        @foreach ($disinte as $x1)
            @php
                if ($dis_ltype == 'lot') {
                    $sumtotalinte += round(floatval(str_replace(',', '', $x1)), 2);
                } //09192018
                if ($dis_ltype == 'crypt') {
                    $sumtotal_icrypt += round(floatval(str_replace(',', '', $x1)), 2);
                }
                if ($dis_ltype == 'epi') {
                    $sumtotal_epi_icrypt += round(floatval(str_replace(',', '', $x1)), 2);
                }
                if ($dis_ltype == 'entombment') {
                    $sumtotalinte += round(floatval(str_replace(',', '', $x1)), 2);
                }
                $sumtotalcr += round(floatval(str_replace(',', '', $x1)), 2);
            @endphp
        @endforeach

        @foreach ($disintvat as $x1)
            @php
                if ($dis_ltype == 'lot') {
                    $sumtotalinte -= round(floatval(str_replace(',', '', $x1)), 2);
                } //09192018
                if ($dis_ltype == 'crypt') {
                    $sumtotal_icrypt -= round(floatval(str_replace(',', '', $x1)), 2);
                }
                if ($dis_ltype == 'epi') {
                    $sumtotal_epi_icrypt -= round(floatval(str_replace(',', '', $x1)), 2);
                }
                if ($dis_ltype == 'entombment') {
                    $sumtotalinte -= round(floatval(str_replace(',', '', $x1)), 2);
                }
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
                @php $comp_acde = trim($nc['acctcode']); @endphp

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
    @endforeach

    @foreach ($newcoa as &$nc)
        @php
            $comp_acde = trim($nc['acctcode']);
            if ($comp_acde == '200 500-01') {
                $nc['credit'] = $sumtotalvat;
            }
            if ($comp_acde == '100 200-01') {
                $nc['credit'] = $sumtotalprin + $sumtotal_entomb;
            }
            if ($comp_acde == '100 200-04') {
                $nc['credit'] = $sumtotal_crypt;
            } //09192018
            if ($comp_acde == '100 200-07') {
                $nc['credit'] = $sumtotal_epi_crypt;
            }
            // if ($comp_acde=="100 200-05") $nc["credit"] = $sumtotal_entomb;
            if ($comp_acde == '400 200-01') {
                $nc['credit'] = $sumtotalinte + $sumtotal_ientomb;
            }
            if ($comp_acde == '400 200-02') {
                $nc['credit'] = $sumtotal_icrypt + $sumtotal_epi_icrypt;
            }
            // if ($comp_acde=="400 200-04") $nc["credit"] = $sumtotal_ientomb;
        @endphp
    @endforeach

    @php $acde = []; @endphp

    @foreach ($newcoa as $key => $row)
        @php $acde[$key] = $row['acctcode']; @endphp
    @endforeach

    @php
        array_multisort($acde, SORT_ASC, $newcoa);
    @endphp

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
                <td width=90>{{ $acctcode }}</td>
                <td width=430>{{ $acctname }}</td>
                <td width=100 align='right'>{{ $pdr }}</td>
                <td width=100 align='right'>{{ $pcr }}</td>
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
        <td colspan=2 align='right'><b>TOTAL</b></td>
        <td align='right'><b>{{ number_format($sumtotaldr, 2) }}</b></td>
        <td align='right'><b>{{ number_format($sumtotalcr, 2) }}</b></td>
    </tr>
</table>
