</table>

{{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

<div style="page-break-after: always; "></div>

@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<div style="position:relative; left:0mm; height:7mm; font-size:11px; width:100%;">

    <table width="100%">
        <tr>
            <td align='left'><b style='font-size:10px;'>BOOK ENTRIES</b></td>
            <td align='right'>
                <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }} ]</b>
            </td>
        </tr>
    </table>

    <table style='font-size:11px; color:#222; width: 100%;'>
        <tr>
            <td width=90 align="center" style="border:1px solid black;">ACCOUNT CODE</td>
            <td width=230 align="center" style="border:1px solid black;">ACCOUNT TITLE</td>
            <td width=100 align="center" style="border:1px solid black;">DEBIT</td>
            <td width=100 align="center" style="border:1px solid black;">CREDIT</td>
        </tr>
    </table>

</div>

<table style="font-size:11px; position:relative; height:7mm; left:0mm; ">
