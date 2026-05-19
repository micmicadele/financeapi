</table>

<div style="page-break-after: always;"></div>

@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<div style="position:relative; width:100%; height:7mm; top:5mm; font-size:9px;">

    <table width="100%">
        <tr>
            <td align='left'><b style='font-size:10px;'>GROSS PROFIT COMPUTATION - LOT</b></td>
            <td align='right'>
                <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }} ]</b>
            </td>
        </tr>
    </table>

    <table style='width:100%; font-size:9px; color:#222;'>
        <tr>
            <td width=62 align="center" style="border:1px solid black;">YEAR</td>
            <td width=62 align="center" style="border:1px solid black;">CASH SALES</td>
            <td width=62 align="center" style="border:1px solid black;">PCF / VAT</td>
            <td width=62 align="center" style="border:1px solid black;">DEV COST</td>
            <td width=62 align="center" style="border:1px solid black;">GROSS PROFIT</td>
            <td width=62 align="center" style="border:1px solid black;">DP</td>
            <td width=62 align="center" style="border:1px solid black;">FP</td>
            <td width=62 align="center" style="border:1px solid black;">MI</td>
            <td width=62 align="center" style="border:1px solid black;">TOTAL</td>
            <td width=40 align="center" style="border:1px solid black;">DISC</td>
            <td width=62 align="center" style="border:1px solid black;">PCF / VAT</td>
            <td width=40 align="center" style="border:1px solid black;">GPR</td>
            <td width=62 align="center" style="border:1px solid black;">GROSS PROFIT</td>
        </tr>
    </table>

</div>

<table style="font-size:9px; position:relative; width:100%; color:#222;">
