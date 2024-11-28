@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<header>
    <div
        style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
    </div>
    <div
        style="text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
        &nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b>
    </div>

    <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
        <img src="eg_logo.png" width=250 height=70 />
    </div>

    <br />

    <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
        <b>{{ $header->branch_name }}</b> <br />
        <p style="font-size:8px!important;">{{ $header->branch_address }}</p>
    </div>

    <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;">
        For the period
        {{ date('m/d/Y', strtotime($header->start_period)) }} to {{ date('m/d/Y', strtotime($header->end_period)) }}
    </div>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:27mm;">
        <table width="100%">
            <tr>
                <td colspan="2" align='left'><b style='font-size:10px;'>{{ $area_details }}</b></td>
            </tr>
            <tr>
                <td align='left'><b style='font-size:15px;'>GROSS PROFIT COMPUTATION - LOT</b></td>
                <td align='right'>
                    <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }} ]</b>
                </td>
            </tr>
        </table>

        <table border=1 style='width:100%; font-size:11px; color:#222;'>
            <tr>
                <td width=40 align="center">YEAR</td>
                <td width=62 align="center">CASH SALES</td>
                <td width=62 align="center">PCF / VAT</td>
                <td width=62 align="center">DEV COST</td>
                <td width=62 align="center">GROSS PROFIT</td>
                <td width=62 align="center">DP</td>
                <td width=62 align="center">FP</td>
                <td width=62 align="center">MI</td>
                <td width=62 align="center">TOTAL</td>
                <td width=40 align="center">DISC</td>
                <td width=62 align="center">PCF / VAT</td>
                <td width=40 align="center">GPR</td>
                <td width=62 align="center">GROSS PROFIT</td>
            </tr>
        </table>
    </div>

</header>
