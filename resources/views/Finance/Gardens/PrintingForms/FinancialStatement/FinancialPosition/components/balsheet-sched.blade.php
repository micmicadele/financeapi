<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <tr>
            <td>
                <div style="font-weight: bold; text-transform: uppercase;">{{ $header['branch_details'] }}</div>
                <div style="text-transform: uppercase;">{{ $header['title'] }}</div>
            </td>
            <td style="text-align: right; font-size: 12px; vertical-align: bottom;">
                As of {{ $header['as_of_date'] }}
            </td>
        </tr>
        @if ($disacctcode != '100 200' && $disacctcode != '200 400')
            <tr>
                <td colspan="2" style="text-align: right; font-size: 12px; vertical-align: bottom;">
                    (With comparative figures as of {{ date('F j, Y', strtotime($header['comparativeenddate'])) }})
                </td>
            </tr>
        @endif
    </table>

    <table style='border: 1px solid black; width:100%; font-size:12px; color:#222;'>
        @if ($disacctcode == '100 200' || $disacctcode == '200 400')
            <th width='150' height='20' style='text-align: center; background-color: #C0C0C0;'>AREA</th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>CONTRACT YEAR</th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>CURRENT</th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>NON-CURRENT</th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>TOTAL</th>
        @elseif($disacctcode == '100 300')
            <th width='145' height='20' style='text-align: center; background-color: #C0C0C0;'>EMPLOYEES NAME</th>
            <th width='150' height='20' style='text-align: center; background-color: #C0C0C0;'>PARTICULARS</th>
            <th width='90' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print1'] }}
            </th>
            <th width='90' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print2'] }}
            </th>
            <th width='90' height='20' style='text-align: center; background-color: #C0C0C0;'>
                INCREASE<br />(DECREASE)
            </th>
        @elseif($disacctcode == '100 1000')
            <th width='180' height='20' style='text-align: center; background-color: #C0C0C0;'>PAYEE</th>
            <th width='145' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print1'] }}</th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print2'] }}</th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>
                INCREASE<br />(DECREASE)
            </th>
        @elseif($disacctcode == '200 100')
            <th width='70' height='20' style='text-align: center; background-color: #C0C0C0;'>DATE</th>
            <th width='70' height='20' style='text-align: center; background-color: #C0C0C0;'>DV NO.</th>
            <th width='200' height='20' style='text-align: center; background-color: #C0C0C0;'>PAYEE</th>
            <th width='60' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print1'] }}
            </th>
            <th width='60' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print2'] }}
            </th>
            <th width='60' height='20' style='text-align: center; background-color: #C0C0C0;'>
                INCREASE<br />(DECREASE)
            </th>
        @else
            <th width='180' height='20' style='text-align: center; background-color: #C0C0C0;'>
                PARTICULARS</th>
            <th width='145' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print1'] }}
            </th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>
                {{ $header['date_print2'] }}
            </th>
            <th width='100' height='20' style='text-align: center; background-color: #C0C0C0;'>
                INCREASE<br />(DECREASE)
            </th>
        @endif
    </table>

</header>
