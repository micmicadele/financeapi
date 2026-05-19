@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
            <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
        </td>
    </table>

    <div style="position:absolute; width:100%; height:7mm; left:0mm;">
        <table width="100%">
            <tr>
                <td align='left'><b style='font-size:10px;'>ORIGINAL LOTS</b></td>
                <td align='right'>
                    <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }} ]</b>
                </td>
            </tr>
        </table>

        <table style='width:100%; font-size:11px; color:#222;'>
            <tr>
                <td width=60 align="center" style="border:1px solid black;">OR Date</td>
                <td width=60 align="center" style="border:1px solid black;">OR No.</td>
                <td width=70 align="center" style="border:1px solid black;">Contract No.</td>
                <td width=160 align="center" style="border:1px solid black;">Payee</td>
                <td width=70 align="center" style="border:1px solid black;">Pay For</td>
                <td width=70 align="center" style="border:1px solid black;">Principal</td>
                <td width=70 align="center" style="border:1px solid black;">Interest</td>
                <td width=10 align="center" style="border:1px solid black;">&nbsp;</td>
                <td width=80 align="center" style="border:1px solid black;">Acct Code</td>
                <td width=70 align="center" style="border:1px solid black;">Debit</td>
                <td width=70 align="center" style="border:1px solid black;">Credit</td>
                <td width=70 align="center" style="border:1px solid black;">EVAT</td>
            </tr>
        </table>
    </div>

</header>
