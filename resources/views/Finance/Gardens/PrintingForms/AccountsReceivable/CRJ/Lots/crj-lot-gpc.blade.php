<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
            <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
        </td>
    </table>
    <div style='position:absolute; top:28mm;'>
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
                <td colspan=13>
                    <b>ORIGINAL LOTS</b>
                </td>
            </tr>
            <tr>
                <td colspan=8>
                    <b>GROSS PROFIT COMPUTATION - LOT</b>
                </td>
                <td colspan=5 align='right'>
                    <b>OR SOURCE: {{ $dis_srcname }} [ {{ $dis_source }} ]</b>
                </td>
            </tr>
            <tr style='color:#fff; font-size:11px; font-weight:800; text-align:center;'>
                <td width=40>YEAR</td>
                <td width=62>CASH SALES</td>
                <td width=62>PCF / VAT</td>
                <td width=62>DEV COST</td>
                <td width=62>GROSS PROFIT</td>
                <td width=62>DP</td>
                <td width=62>FP</td>
                <td width=62>MI</td>
                <td width=62>TOTAL</td>
                <td width=40>DISC</td>
                <td width=62>PCF / VAT</td>
                <td width=40>GPR</td>
                <td width=62>GROSS PROFIT</td>
            </tr>
        </table>
    </div>
</header>

<table border=0 cellspacing=0 cellpadding=0 style='font-size:9px; font-weight:600;'>

    @foreach ($gpc_data as $row)
        <tr>
            <td width=40 align='center'>{{ $contyear }}</td>
            <td width=62 align='right'>{{ $col1 }}</td>
            <td width=62 align='right'>{{ $col2 }}</td>
            <td width=62 align='right'>{{ $col3 }}</td>
            <td width=62 align='right'>{{ $col4 }}</td>
            <td width=62 align='right'>{{ $col5 }}</td>
            <td width=62 align='right'>{{ $col6 }}</td>
            <td width=62 align='right'>{{ $col7 }}</td>
            <td width=62 align='right'>{{ $col9a }}</td>
            <td width=40 align='right'>{{ $coldisc }}</td>
            <td width=62 align='right'>{{ $col8 }}</td>
            <td width=40 align='right'>{{ $col9 }}</td>
            <td width=62 align='right'>{{ $col10 }}</td>
        </tr>
    @endforeach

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
        <td width=62 align='right'><b>{{ number_format($col101, 2) }}</b></td>
    </tr>
    <tr>
        <td colspan=13><br /></td>
    </tr>
    <tr>
        <td colspan=13>
            <hr />
        </td>
    </tr>
    <tr>
        <td width=40><b>TOTAL</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol11, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol21, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol31, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol41, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol51, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol61, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol71, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol91, 2) }}</b></td>
        <td width=40 align='right'><b>{{ number_format($gcolx1, 2) }}</b></td>
        <td width=62 align='right'><b>{{ number_format($gcol81, 2) }}</b></td>
        <td width=40>&nbsp;</td>
        <td width=62 align='right'><b>{{ number_format($gcol101, 2) }}</b></td>
    </tr>
    <tr>
        <td colspan=13>{{ str_repeat('=', 150) }}</td>
    </tr>
    <tr>
        <td colspan=13><br /></td>
    </tr>
</table>
