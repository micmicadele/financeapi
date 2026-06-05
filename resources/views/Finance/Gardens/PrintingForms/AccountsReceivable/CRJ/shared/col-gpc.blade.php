@if (($gpc_key ?? 'lots') === 'disc')
    <tr>
        <td width=62 align="center" style="border:1px solid black;">YEAR</td>
        <td width=62 align="center" style="border:1px solid black;">AMOUNT</td>
        <td width=62 align="center" style="border:1px solid black;">PCF + VAT</td>
        <td width=62 align="center" style="border:1px solid black;">NET DISC</td>
        <td width=62 align="center" style="border:1px solid black;">GPR RATE</td>
        <td width=62 align="center" style="border:1px solid black;">GROSS PROFIT</td>
        <td width=62 align="center" style="border:1px solid black;">NET DISC AMT</td>
    </tr>
@elseif (in_array($gpc_key ?? 'lots', ['plan', 'plus']))
    <tr>
        <td width=40 align="center" style="border:1px solid black;">YR</td>
        <td width=62 align="center" style="border:1px solid black;">CASH SALES</td>
        <td width=62 align="center" style="border:1px solid black;">VAT</td>
        <td width=62 align="center" style="border:1px solid black;">COST (60)</td>
        <td width=62 align="center" style="border:1px solid black;">GROSS PROFIT</td>
        <td width=62 align="center" style="border:1px solid black;">DP</td>
        <td width=62 align="center" style="border:1px solid black;">FP</td>
        <td width=62 align="center" style="border:1px solid black;">MI</td>
        <td width=62 align="center" style="border:1px solid black;">TOTAL</td>
        <td width=62 align="center" style="border:1px solid black;">PCF / VAT</td>
        <td width=40 align="center" style="border:1px solid black;">GPR</td>
        <td width=62 align="center" style="border:1px solid black;">GROSS PROFIT</td>
    </tr>
@else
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
@endif
