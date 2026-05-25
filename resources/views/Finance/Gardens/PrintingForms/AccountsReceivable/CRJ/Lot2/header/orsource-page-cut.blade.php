</table>

{{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

<div style="page-break-after: always; "></div>

@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<div style="position:relative; width:100%; left:0mm; top:8mm; height:7mm; font-size:11px;">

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

<table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:12mm; ">
