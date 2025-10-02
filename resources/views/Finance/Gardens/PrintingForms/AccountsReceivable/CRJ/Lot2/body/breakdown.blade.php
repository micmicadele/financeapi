@if (count($breakdown) > 0)

    <table style="font-size:11px; position:relative; height:7mm; left:0mm; top:10mm; color:#222;">

        <tr>
            <td colspan="3" align='left'>
                <b style='font-size:15px;'>JV # {{ $jvno }} UNREALIZED GROSS PROFIT - BREAKDOWN</b>
            </td>
        </tr>

        <tr>
            <td width=90 align="center" height=12 style="border:1px solid black;">YEAR</td>
            <td width=100 align="center" style="border:1px solid black;">LOT</td>
            <td width=100 align="center" style="border:1px solid black;">PLAN</td>
        </tr>

        @php
            $counter = 0;
            $total_row = count($breakdown);
        @endphp

        @foreach ($breakdown as $data)
            @php
                $counter++;
            @endphp

            @if ($total_row == $counter)
                <tr>
                    <td align='right'>
                        <b>{{ $data['xcontyear'] }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $data['xonlot'] }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $data['xonplan'] }}</b>
                    </td>
                </tr>
            @else
                <tr style="border-bottom: 1px dotted black">
                    <td width=90 height=8 align="left">
                        {{ $data['xcontyear'] }}
                    </td>
                    <td width=100 align="right">
                        {{ $data['xonlot'] }}
                    </td>
                    <td width=100 align="right">
                        {{ $data['xonplan'] }}
                    </td>
                </tr>
            @endif
        @endforeach

    </table>

@endif
