<header>
    <div
        style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
    </div>

    <div
        style='text-align:left; position:absolute; width:180mm; height:8mm; left:16mm; top:0mm; background:#E3E3E3; font-size:20px; '>
        <b>STATEMENT OF FINANCIAL POSITION &nbsp; {{ $header['draft'] }}</b>
    </div>

    <div style='position:absolute; width:80mm; height:12mm; left:4mm; top:8mm;'>
        <img src="eg_logo.png" width=250 height=70 />
    </div>

    <br />

    <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
        <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
        <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
    </div>

    <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;">
        <b>{{ $header['period_covered'] }}</b>
    </div>

    @if ($disacctcode != '100 200' || $disacctcode != '200 400')
        <div style='position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:20mm; font-size:12px;'>
            (With comparative figures as of {{ date('F j, Y', strtotime($header->comparativeenddate)) }} )</div>";
    @endif

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:27mm;">
        @if ($disacctcode == '100 200' || $disacctcode == '200 400')
            <th width='450' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>AREA</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>CONTRACT YEAR</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>CURRENT</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>NON-CURRENT</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>TOTAL</th>
        @elseif($disacctcode == '100 300')
            <th width='300' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>EMPLOYEES NAME</th>
            <th width='300' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>PARTICULARS</th>
            <th width='125' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print1</th>
            <th width='125' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print2</th>
            <th width='125' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>INCREASE<br />(DECREASE)
            </th>
        @elseif($disacctcode == '100 1000')
            <th width='585' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>PAYEE</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print1</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print2</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>INCREASE<br />(DECREASE)
            </th>
        @elseif($disacctcode == '200 100')
            <th width='95' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>DATE</th>
            <th width='95' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>DV NO.</th>
            <th width='450' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>PAYEE</th>
            <th width='110' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print1</th>
            <th width='110' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print2</th>
            <th width='110' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>
                INCREASE<br />(DECREASE)
            </th>
        @else
            <th width='585' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>PARTICULARS</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print1</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>$date_print2</th>
            <th width='130' height='20' valign='middle' align='center' bgcolor='#C0C0C0'>
                INCREASE<br />(DECREASE)
            </th>
        @endif
    </div>

</header>
