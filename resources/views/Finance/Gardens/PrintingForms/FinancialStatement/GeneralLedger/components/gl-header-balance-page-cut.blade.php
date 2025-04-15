</table>

<footer>
    <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
        <tr>
            <td style='text-align: left; width: 50%; font-size:9px;'>
                <b>{{ date('j-F Y h:i a') }}</b>
            </td>
            <td style="text-align: right; width: 50%; font-size:9px;">
                <strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>

<div style="page-break-after: always; "></div>
<div style="font-weight: bold; text-transform: uppercase; margin-bottom: 5mm;">{{ $header['title'] }}</div>
<div style=" position:absolute; width:100%; height:6mm; ">
    <table border='1' style='font-size:11px;'>
        <tr>
            <th width='15mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>No.</th>
            <th width='25mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Account Code</th>
            <th width='95mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Account Name</th>
            <th width='30mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Debit</th>
            <th width='30mm' height='8' style='text-align:center; ' bgcolor='#f2f2f2'>Credit</th>
        </tr>
    </table>
</div>

<table style="font-size:11px; position:relative; width:80%; height:6mm; top:8mm;">