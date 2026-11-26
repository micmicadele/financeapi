@if (count($breakdown) > 0)
    @php
        $showPlanPlus = array_key_exists('xonplanplus', $breakdown[0]);
        $colspan      = $showPlanPlus ? 4 : 3;
        $counter      = 0;
        $total_row    = count($breakdown);
    @endphp

    <table style="font-size:11px; position:relative; height:7mm; left:0mm; color:#222;">
        <tr>
            <td colspan="{{ $colspan }}" align='left'>
                <b style='font-size:15px;'>JV # {{ $jvno }} UNREALIZED GROSS PROFIT - BREAKDOWN PER YEAR</b>
            </td>
        </tr>
        <tr>
            <td width=100 align="center" height=12 style="border:1px solid black;">YEAR</td>
            <td width=120 align="center" style="border:1px solid black;">LOT</td>
            <td width=120 align="center" style="border:1px solid black;">PLAN</td>
            @if ($showPlanPlus)
                <td width=120 align="center" style="border:1px solid black;">PLAN PLUS</td>
            @endif
        </tr>

        @foreach ($breakdown as $data)
            @php $counter++; @endphp
            @if ($total_row == $counter)
                <tr>
                    <td colspan="{{ $colspan }}"><hr /></td>
                </tr>
                <tr>
                    <td align='left'><b>{{ $data['xcontyear'] }}</b></td>
                    <td align='right'><b>{{ $data['xonlot'] }}</b></td>
                    <td align='right'><b>{{ $data['xonplan'] }}</b></td>
                    @if ($showPlanPlus)
                        <td align='right'><b>{{ $data['xonplanplus'] ?? '-' }}</b></td>
                    @endif
                </tr>
            @else
                <tr style="border-bottom: 1px dotted black">
                    <td width=100 height=8 align="left">{{ $data['xcontyear'] }}</td>
                    <td width=120 align="right">{{ $data['xonlot'] }}</td>
                    <td width=120 align="right">{{ $data['xonplan'] }}</td>
                    @if ($showPlanPlus)
                        <td width=120 align="right">{{ $data['xonplanplus'] ?? '-' }}</td>
                    @endif
                </tr>
            @endif
        @endforeach
    </table>
@endif
