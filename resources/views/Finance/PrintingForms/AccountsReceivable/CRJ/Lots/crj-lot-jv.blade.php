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

<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>
    {{ $header1 }}

    @if (
        $totalgprlot > 0 ||
            $totalgprplan > 0 ||
            $totalgprcrypt > 0 ||
            $totalgprentomb > 0 ||
            $totaloutput > 0 ||
            $totaldiscount > 0)
        @php
            $jvno1 = $jvno . '-01';
            $jvno2 = $jvno . '-03';
        @endphp

        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
                <td colspan=4>JV # $jvno1</td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
                <td width=100>ACCOUNT CODE</td>
                <td width=350>ACCOUNT NAME</td>
                <td width=120>DEBIT</td>
                <td width=120>CREDIT</td>
            </tr>

            @if ($totalgprlot > 0)
                <tr>
                    <td>200 400-01</td>
                    <td>UNREALIZED GROSS PROFIT LOT</td>
                    <td align='right'>{{ number_format($totalgprlot + $totalgprentomb, 2) }}</td>
                    <td>&nbsp;</td>
                </tr>
            @endif

            @if ($totalgprcrypt > 0)
                <tr>
                    <td>200 400-04</td>
                    <td>UNREALIZED GROSS PROFIT CRYPT</td>
                    <td align='right'>{{ number_format($totalgprcrypt, 2) }}</td>
                    <td>&nbsp;</td>
                </tr>
            @endif

            @if ($totalgprplan > 0)
                <tr>
                    <td>200 400-02</td>
                    <td>UNREALIZED GROSS PROFIT PLAN</td>
                    <td align='right'>{{ number_format($totalgprplan, 2) }}</td>
                    <td>&nbsp;</td>
                </tr>
            @endif

            @if ($totalgprlot > 0 || $totalgprplan > 0 || $totalgprcrypt > 0)
                @if ($totalgprlot > 0)
                    <tr>
                        <td>400 100-09</td>
                        <td>REALIZED GROSS PROFIT - LOT</td>
                        <td>&nbsp;</td>
                        <td align='right'>{{ number_format($totalgprlot + $totalgprentomb, 2) }}</td>
                    </tr>
                @endif

                @if ($totalgprcrypt > 0)
                    <tr>
                        <td>400 100-10</td>
                        <td>REALIZED GROSS PROFIT - CRYPT</td>
                        <td>&nbsp;</td>
                        <td align='right'>{{ number_format($totalgprcrypt, 2) }}</td>
                    </tr>
                @endif

                @if ($totalgprplan > 0)
                    <tr>
                        <td>400 100-11</td>
                        <td>REALIZED GROSS PROFIT - PLAN</td>
                        <td>&nbsp;</td>
                        <td align='right'>{{ number_format($totalgprplan, 2) }}</td>
                    </tr>
                @endif

                <tr>
                    <td colspan=2>&nbsp;</td>
                    <td colspan=2>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td colspan=2 align='right'><b>TOTAL</b></td>
                    <td align='right'>
                        <b>{{ number_format($totalgprlot + $totalgprcrypt + $totalgprentomb + $totalgprplan, 2) }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ number_format($totalgprlot + $totalgprcrypt + $totalgprentomb + $totalgprplan, 2) }}</b>
                    </td>
                </tr>
            @endif
        </table>

        {{-- JV #3 = Adjustment on rebates and discounts --}}
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
                <td colspan=4>JV # $jvno2</td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
                <td width=100>ACCOUNT CODE</td>
                <td width=350>ACCOUNT NAME</td>
                <td width=120>DEBIT</td>
                <td width=120>CREDIT</td>
            </tr>
            @if ($totaloutput > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0 || $totalevat_crypt > 0)
                @php
                    $total_ugp_crypt = $totaldisc_crypt + $total_vat_disc1 + $totalevat_crypt;
                    $total_ugp_entomb = $totaldisc_entomb + $total_vat_disc2 + $totalevat_entomb;
                    $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput + $total_ugp_entomb;
                    $total_ugp_plan = $totalevat_plan;
                @endphp

                @if ($total_ugp_lot > 0)
                    <tr>
                        <td>200 400-01</td>
                        <td>UNREALIZED GROSS PROFIT LOT</td>
                        <td align='right'>{{ number_format($total_ugp_lot, 2) }}</td>
                        <td>&nbsp;</td>
                    </tr>
                @endif

                @if ($total_ugp_crypt > 0)
                    <tr>
                        <td>200 400-04</td>
                        <td>UNREALIZED GROSS PROFIT CRYPT</td>
                        <td align='right'>{{ number_format($total_ugp_crypt, 2) }}</td>
                        <td>&nbsp;</td>
                    </tr>
                @endif

                @if ($total_ugp_plan > 0)
                    <tr>
                        <td>200 400-02</td>
                        <td>UNREALIZED GROSS PROFIT PLAN</td>
                        <td align='right'>{{ number_format($total_ugp_plan, 2) }}</td>
                        <td>&nbsp;</td>
                    </tr>
                @endif
            @endif

            @php
                $dis_totaldiscount = $totaldiscount + $totaldisc_crypt + $totaldisc_entomb;
            @endphp

            @if ($dis_totaldiscount > 0)
                <tr>
                    <td>502 210</td>
                    <td>REBATES AND DISCOUNTS</td>
                    <td>&nbsp;</td>
                    <td align='right'>{{ number_format($dis_totaldiscount + $total_vat_disc + $total_vat_disc1, 2) }}
                    </td>
                </tr>
            @endif

            @php
                $dis_totaloutput = $totaloutput + $totalevat_crypt + $totalevat_entomb + $totalevat_plan;
            @endphp

            @if ($dis_totaloutput > 0)
                <tr>
                    <td>200 500-01</td>
                    <td>EVAT - OUTPUT TAX</td>
                    <td>&nbsp;</td>
                    <td align='right'>{{ number_format($dis_totaloutput, 2) }}</td>
                </tr>
            @endif

            @if ($totaloutput > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0)
                <tr>
                    <td colspan=2>&nbsp;</td>
                    <td colspan=2>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td colspan=2 align='right'><b>TOTAL</b></td>
                    <td align='right'>
                        <b>{{ number_format($dis_totaldiscount + $total_vat_disc1 + $total_vat_disc + $dis_totaloutput, 2) }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ number_format($dis_totaldiscount + $total_vat_disc + $total_vat_disc1 + $dis_totaloutput, 2) }}</b>
                    </td>
                </tr>
            @endif
        </table>
    @endif


    {{-- page2 --}}
    @if (count($jv1arrdetails) > 0)
        @php sort($jv1arrdetails); @endphp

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
            <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>
                {{ $braddr }}</div>

            <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>
                For the period {{ date('m/d/Y', strtotime($date1)) }} to {{ date('m/d/Y', strtotime($date2)) }}
            </div>
        </header>

        {{ $header2 }}

        @php $jvno1 = $jvno . '-01'; @endphp

        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
                <td colspan=4>JV # {{ $jvno1 }} UNREALIZED GROSS PROFIT - BREAKDOWN</td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
                <td width=100>YEAR</td>
                <td width=120>LOT</td>
                <td width=120>PLAN</td>
            </tr>

            @foreach ($jv1arrdetails as $row)
                @php
                    $xcontyear = $row['contyear'];
                    $xonlot = $row['onlot'];
                    $xonplan = $row['onplan'];
                    $txonlot += $xonlot;
                    $txonplan += $xonplan;

                    if ($xonlot <= 0) {
                        $xonlot = '-';
                    }
                    if ($xonplan <= 0) {
                        $xonplan = '-';
                    }
                @endphp

                <tr>
                    <td>$xcontyear</td>
                    <td align=right>{{ number_format($xonlot, 2) }}</td>
                    <td align=right>{{ number_format($xonplan, 2) }}</td>
                </tr>
            @endforeach

            <tr>
                <td colspan=3>
                    <hr />
                </td>
            </tr>
            <tr><b>
                    <td>TOTAL</td>
                    <td align=right>{{ number_format($txonlot, 2) }}</td>
                    <td align=right>{{ number_format($txonplan, 2) }}</td>
                </b>
            </tr>
        </table>
    @endif
</page>
