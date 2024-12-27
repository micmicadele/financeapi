</table>

@include('Finance.components.page-footer', ['footer_details' => (array) $header])

<div style="page-break-after: always; "></div>

@php
    $source_details = explode('^', $branch);
    $or_brcode = $source_details[0];
    $or_brname = $source_details[1];
@endphp

<div style="position:relative; width:100%; left:0mm; top:8mm; height:7mm; font-size:11px;">

    <table width="100%">
        <tr>
            <td align='left'><b style='font-size:10px;'>BOOK ENTRIES</b></td>
            <td align='right'>
                <b style='font-size:10px;'>OR SOURCE: {{ $or_brname }} [{{ $or_brcode }} ]</b>
            </td>
        </tr>
    </table>

    <table border='1' style='width:100%; font-size:11px; color:#222;'>
        <tr>
            <td width=90 align="center">ACCOUNT CODE</td>
            <td width=230 align="center">ACCOUNT TITLE</td>
            <td width=100 align="center">DEBIT</td>
            <td width=100 align="center">CREDIT</td>
        </tr>
    </table>

</div>

<table border=1 style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:12mm; ">
