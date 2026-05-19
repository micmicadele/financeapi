@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<header>
    <table style="font-size: 14px; border-bottom: solid 1px black;">
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
            <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
        </td>
    </table>

    <div style="position:absolute; height:7mm; left:0mm; width: 100%;">
        <table width="100%">
            <tr>
                <td align='left'><b style='font-size:10px;'>BOOK ENTRIES</b></td>
                <td align='right'>
                    <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }} ]</b>
                </td>
            </tr>
        </table>

        <table style=' font-size:11px; color:#222; width:100%;'>
            <tr>
                <td width=90 align="center" style="border:1px solid black;">ACCOUNT CODE</td>
                <td width=230 align="center" style="border:1px solid black;">ACCOUNT TITLE</td>
                <td width=100 align="center" style="border:1px solid black;">DEBIT</td>
                <td width=100 align="center" style="border:1px solid black;">CREDIT</td>
            </tr>
        </table>
    </div>

</header>
