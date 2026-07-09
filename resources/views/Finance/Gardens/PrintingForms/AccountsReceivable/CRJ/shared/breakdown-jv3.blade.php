@if (count($breakdown_jv3) > 0)
    @php
        $counter   = 0;
        $total_row = count($breakdown_jv3);
    @endphp

    <table style="font-size:11px; position:relative; height:7mm; left:0mm; color:#222;">
        <tr>
            <td colspan="4" align='left'>
                <b style='font-size:15px;'>JV # {{ $jvno }} UNREALIZED GROSS PROFIT - BREAKDOWN PER YEAR</b>
            </td>
        </tr>
        <tr>
            <td width=100 align="center" height=12 style="border:1px solid black;">YEAR</td>
            <td width=120 align="center" style="border:1px solid black;">LOT</td>
            <td width=120 align="center" style="border:1px solid black;">PLAN</td>
            <td width=120 align="center" style="border:1px solid black;">PLAN PLUS</td>
        </tr>

        @foreach ($breakdown_jv3 as $data)
            @php $counter++; @endphp
            @if ($total_row == $counter)
                <tr><td colspan="4"><hr /></td></tr>
                <tr>
                    <td align='left'><b>{{ $data['xcontyear'] }}</b></td>
                    <td align='right'><b>{{ $data['xonlot'] }}</b></td>
                    <td align='right'><b>{{ $data['xonplan'] }}</b></td>
                    <td align='right'><b>{{ $data['xonplanplus'] }}</b></td>
                </tr>
            @else
                <tr style="border-bottom: 1px dotted black">
                    <td width=100 height=8 align="left">{{ $data['xcontyear'] }}</td>
                    <td width=120 align="right">{{ $data['xonlot'] }}</td>
                    <td width=120 align="right">{{ $data['xonplan'] }}</td>
                    <td width=120 align="right">{{ $data['xonplanplus'] }}</td>
                </tr>
            @endif
        @endforeach
    </table>
@endif
