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
        {{ $braddr }}
    </div>

    <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>
        For the period
        {{ date('m/d/Y', strtotime($date1)) }} to {{ date('m/d/Y', strtotime($date2)) }}
    </div>

    <div style='position:absolute; top:28mm;'>
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
                <td colspan=7>
                    <font style='font-size:10px;'><b>ORIGINAL LOTS</b></font>
                </td>
            </tr>
            <tr>
                <td colspan=4>
                    <font style='font-size:15px;'><b>GPR - DISCOUNTS</b></font>
                </td>
                <td colspan=3 align='right'>
                    <font style='font-size:10px;'><b>OR SOURCE: {{ $dis_srcname }} [ {{ $dis_source }} ]</b></font>
                </td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:11px; font-weight:800; text-align:center;'>
                <td width=50>YEAR</td>
                <td width=100>GROSS DISCOUNT</td>
                <td width=100>PCF / VAT</td>
                <td width=100>NET OF PCF/VAT</td>
                <td width=50>GPR</td>
                <td width=100>UNREALIZED GP</td>
                <td width=100>NET DISCOUNT</td>
            </tr>
        </table>
    </div>
</header>

<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>{{ $header1 }}
    <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>

        @foreach ($collection as $item)
            <tr>
                <td colspan=7>
                    <hr />
                </td>
            </tr>
            <tr>
                <td width=50><b style='font-size:8px;'>SUB-TOTAL</b></td>
                <td width=100 align='right'><b>{{ number_format($col11, 2) }}</b></td>
                <td width=100 align='right'><b>{{ number_format($col21, 2) }}</b></td>
                <td width=100 align='right'><b>{{ number_format($col31, 2) }}</b></td>
                <td width=50 align='right'><b>&nbsp;</b></td>
                <td width=100 align='right'><b>{{ number_format($col41, 2) }}</b></td>
                <td width=100 align='right'><b>{{ number_format($col51, 2) }}</b></td>

            </tr>
            <tr>
                <td colspan=7><br /></td>
            </tr>

            @php
                $col11 = 0;
                $col21 = 0;
                $col31 = 0;
                $col41 = 0;
                $col51 = 0;
            @endphp

            @if ($discyear != 0)
                <tr>
                    <td width=50 align='center'>{{ $contyear }}</td>
                    <td width=100 align='right'>{{ $col1 }}</td>
                    <td width=100 align='right'>{{ $col2 }}</td>
                    <td width=100 align='right'>{{ $col3 }}</td>
                    <td width=50 align='right'>{{ $col4 }}</td>
                    <td width=100 align='right'>{{ $col5 }}</td>
                    <td width=100 align='right'>{{ $col6 }}</td>
                </tr>
            @endif

            @if ($printba != 'no')
                <tr>
                    <td colspan=7>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width=50><b style='font-size:8px;'>SUB-TOTAL</b></td>
                    <td width=100 align='right'><b>{{ number_format($col11, 2) }}</b></td>
                    <td width=100 align='right'><b>{{ number_format($col21, 2) }}</b></td>
                    <td width=100 align='right'><b>{{ number_format($col31, 2) }}</b></td>
                    <td width=50 align='right'><b>&nbsp;</b></td>
                    <td width=100 align='right'><b>{{ number_format($col41, 2) }}</b></td>
                    <td width=100 align='right'><b>{{ number_format($col51, 2) }}</b></td>

                </tr>
                <tr>
                    <td colspan=7><br /></td>
                </tr>
                //-- Grand Total
                <tr>
                    <td colspan=7>
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width=50><b>TOTAL</b></td>
                    <td width=100 align='right'><b>{{ number_format($gcol11, 2) }}</b></td>
                    <td width=100 align='right'><b>{{ number_format($gcol21, 2) }}</b></td>
                    <td width=100 align='right'><b>{{ number_format($gcol31, 2) }}</b></td>
                    <td width=50 align='right'><b>&nbsp;</b></td>
                    <td width=100 align='right'><b>{{ number_format($gcol41, 2) }}</b></td>
                    <td width=100 align='right'><b>{{ number_format($gcol51, 2) }}</b></td>

                </tr>
                <tr>
                    <td colspan=7>{{ str_repeat('=', 98) }}</td>
                </tr>
            @endif
        @endforeach
    </table>
