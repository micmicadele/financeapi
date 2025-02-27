    <table border=1 style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:27mm; color:#222;">
        @php
            $tempareaid = '';
            $ttotal = $ttotal1 = $ttotal2 = 0;
            $xprint_total = $xprint_total1 = $xprint_total2 = 0;
        @endphp

        @foreach ($disarray as $row)
            @php
                $areaid = trim($row['areaid']);
                $areaname = trim($row['areaname']);
                $contyr = trim($row['contyr']);
                $total = round(floatval($row['total']), 2);
                $total1 = round(floatval($row['total1']), 2);
                $total2 = floatval($row['total2']);

                $ttotal += floatval($total);
                $ttotal1 += floatval($total1);
                $ttotal2 += floatval($total2);

                $xprint_total += floatval($total);
                $xprint_total1 += floatval($total1);
                $xprint_total2 += floatval($total2);

                if ($total == 0 || $total == -0) {
                    $total = '-';
                } else {
                    $total = number_format($total, 2);
                }
                if ($total1 == 0 || $total1 == -0) {
                    $total1 = '-';
                } else {
                    $total1 = number_format($total1, 2);
                }
                if ($total2 == 0 || $total2 == -0) {
                    $total2 = '-';
                } else {
                    $total2 = number_format($total2, 2);
                }
            @endphp

            @if ($areaid != $tempareaid)
                <tr>
                    <td width='150'>{{ $areaname }}</td>
                    <td width='100' align='center'>{{ $contyr }}</td>
                    <td width='100' align='right'>{{ $total }}</td>
                    <td width='100' align='right'>{{ $total1 }} </td>
                    <td width='100' align='right'>{{ $total2 }}</td>
                </tr>
            @else
                <tr>
                    <td width='150'>&nbsp;</td>
                    <td width='100' align='center'>{{ $contyr }}</td>
                    <td width='100' align='right'>{{ $total }}</td>
                    <td width='100' align='right'>{{ $total1 }} </td>
                    <td width='100' align='right'>{{ $total2 }}</td>
                </tr>
            @endif

            @php
                $tempareaid = $areaid;
            @endphp
        @endforeach

        @php
            if ($ttotal == 0) {
                $ttotal = '-';
            } else {
                $ttotal = number_format($ttotal, 2);
            }
            if ($ttotal1 == 0) {
                $ttotal1 = '-';
            } else {
                $ttotal1 = number_format($ttotal1, 2);
            }
            if ($ttotal2 == 0) {
                $ttotal2 = '-';
            } else {
                $ttotal2 = number_format($ttotal2, 2);
            }
        @endphp

        <tr>
            <td colspan=2>&nbsp;</td>
            <td width='100'>
                <hr />
            </td>
            <td width='100'>
                <hr />
            </td>
            <td width='100'>
                <hr />
            </td>
        </tr>
        <tr>
            <td width='150'>&nbsp;</td>
            <td width='100' align='right'><b>TOTAL</b></td>
            <td width='100' align='right'><b>{{ $ttotal }}</b></td>
            <td width='100' align='right'><b>{{ $ttotal1 }}</b></td>
            <td width='100' align='right'><b>{{ $ttotal2 }}</b></td>
        </tr>
    </table>
