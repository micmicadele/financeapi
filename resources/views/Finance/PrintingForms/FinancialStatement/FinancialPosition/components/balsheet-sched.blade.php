<header>
    <div
        style="position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
    </div>

    <div
        style='text-align:left; position:absolute; width:188mm; height:8mm; left:16mm; top:0mm; background:#E3E3E3; font-size:16px; '>
        <b>STATEMENT OF FINANCIAL POSITION - {{ $header['title'] }} &nbsp; {{ $header['draft'] }}</b>
    </div>

    <div style='position:absolute; width:80mm; height:12mm; left:4mm; top:7mm;'>
        <img src="eg_logo.png" width=250 height=70 />
    </div>

    <br />

    <div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:11mm; font-size:12px;">
        <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
        <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
    </div>

    <div style="position:absolute; width:80mm; height:5mm; text-align:right; right:5mm; top:22mm; font-size:12px;">
        <b>{{ $header['period_covered'] }}</b>
    </div>

    @if ($disacctcode != '100 200' || $disacctcode != '200 400')
        <div style='position:absolute; width:80mm; height:5mm; text-align:left; left:7mm; top:23mm; font-size:9px;'>
            (With comparative figures as of {{ date('F j, Y', strtotime($header['comparativeenddate'])) }} )</div>
    @endif

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:32mm;">
        <table border=1 style='width:100%; font-size:11px; color:#222;'>
            @if ($disacctcode == '100 200' || $disacctcode == '200 400')
                <th width='150' height='20' style='text-align: center' bgcolor='#E3E3E3'>AREA</th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>CONTRACT YEAR</th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>CURRENT</th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>NON-CURRENT</th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>TOTAL</th>
            @elseif($disacctcode == '100 300')
                <th width='145' height='20' style='text-align: center' bgcolor='#E3E3E3'>EMPLOYEES NAME</th>
                <th width='150' height='20' style='text-align: center' bgcolor='#E3E3E3'>PARTICULARS</th>
                <th width='90' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print1'] }}
                </th>
                <th width='90' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print2'] }}
                </th>
                <th width='90' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    INCREASE<br />(DECREASE)
                </th>
            @elseif($disacctcode == '100 1000')
                <th width='180' height='20' style='text-align: center' bgcolor='#E3E3E3'>PAYEE</th>
                <th width='145' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print1'] }}</th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print2'] }}</th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    INCREASE<br />(DECREASE)
                </th>
            @elseif($disacctcode == '200 100')
                <th width='70' height='20' style='text-align: center' bgcolor='#E3E3E3'>DATE</th>
                <th width='70' height='20' style='text-align: center' bgcolor='#E3E3E3'>DV NO.</th>
                <th width='200' height='20' style='text-align: center' bgcolor='#E3E3E3'>PAYEE</th>
                <th width='60' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print1'] }}
                </th>
                <th width='60' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print2'] }}
                </th>
                <th width='60' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    INCREASE<br />(DECREASE)
                </th>
            @else
                <th width='180' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    PARTICULARS</th>
                <th width='145' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print1'] }}
                </th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    {{ $header['date_print2'] }}
                </th>
                <th width='100' height='20' style='text-align: center' bgcolor='#E3E3E3'>
                    INCREASE<br />(DECREASE)
                </th>
            @endif
        </table>
    </div>

</header>
