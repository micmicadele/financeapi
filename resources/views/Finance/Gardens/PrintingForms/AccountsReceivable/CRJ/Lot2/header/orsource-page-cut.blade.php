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

    <table border='1' style='width:100%; font-size:11px; color:#222;'>
        <tr>
            <td width=60 align="center">OR Date</td>
            <td width=60 align="center">OR No.</td>
            <td width=70 align="center">Contract No.</td>
            <td width=160 align="center">Payee</td>
            <td width=70 align="center">Pay For</td>
            <td width=70 align="center">Principal</td>
            <td width=70 align="center">Interest</td>
            <td width=10 align="center">&nbsp;</td>
            <td width=80 align="center">Acct Code</td>
            <td width=70 align="center">Debit</td>
            <td width=70 align="center">Credit</td>
            <td width=70 align="center">EVAT</td>
        </tr>
    </table>

</div>

<table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:12mm; ">
