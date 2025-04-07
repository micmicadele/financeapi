<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <td>
            <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
            <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">
                {{ $header['period_covered'] }}
            </div>

            @if ($disacctcode != '100 200' || $disacctcode != '200 400')
                <div style='font-size:12px;'>
                    (With comparative figures as of {{ date('F j, Y', strtotime($header['comparativeenddate'])) }} )
                </div>
            @endif
        </td>
    </table>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:32mm;">
        <table border=1 style='width:100%; font-size:12px; color:#222;'>
            @if ($disacctcode == '100 200' || $disacctcode == '200 400')
                <th width='150' height='20' style='text-align: center'>AREA</th>
                <th width='100' height='20' style='text-align: center'>CONTRACT YEAR</th>
                <th width='100' height='20' style='text-align: center'>CURRENT</th>
                <th width='100' height='20' style='text-align: center'>NON-CURRENT</th>
                <th width='100' height='20' style='text-align: center'>TOTAL</th>
            @elseif($disacctcode == '100 300')
                <th width='145' height='20' style='text-align: center'>EMPLOYEES NAME</th>
                <th width='150' height='20' style='text-align: center'>PARTICULARS</th>
                <th width='90' height='20' style='text-align: center'>
                    {{ $header['date_print1'] }}
                </th>
                <th width='90' height='20' style='text-align: center'>
                    {{ $header['date_print2'] }}
                </th>
                <th width='90' height='20' style='text-align: center'>
                    INCREASE<br />(DECREASE)
                </th>
            @elseif($disacctcode == '100 1000')
                <th width='180' height='20' style='text-align: center'>PAYEE</th>
                <th width='145' height='20' style='text-align: center'>
                    {{ $header['date_print1'] }}</th>
                <th width='100' height='20' style='text-align: center'>
                    {{ $header['date_print2'] }}</th>
                <th width='100' height='20' style='text-align: center'>
                    INCREASE<br />(DECREASE)
                </th>
            @elseif($disacctcode == '200 100')
                <th width='70' height='20' style='text-align: center'>DATE</th>
                <th width='70' height='20' style='text-align: center'>DV NO.</th>
                <th width='200' height='20' style='text-align: center'>PAYEE</th>
                <th width='60' height='20' style='text-align: center'>
                    {{ $header['date_print1'] }}
                </th>
                <th width='60' height='20' style='text-align: center'>
                    {{ $header['date_print2'] }}
                </th>
                <th width='60' height='20' style='text-align: center'>
                    INCREASE<br />(DECREASE)
                </th>
            @else
                <th width='180' height='20' style='text-align: center'>
                    PARTICULARS</th>
                <th width='145' height='20' style='text-align: center'>
                    {{ $header['date_print1'] }}
                </th>
                <th width='100' height='20' style='text-align: center'>
                    {{ $header['date_print2'] }}
                </th>
                <th width='100' height='20' style='text-align: center'>
                    INCREASE<br />(DECREASE)
                </th>
            @endif
        </table>
    </div>

</header>
