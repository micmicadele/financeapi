@if (count($disarray) > 0)
    @php
        $ttotal = $ttotal1 = $ttotal2 = 0;
        $tempareaid = '';
    @endphp

    <table cellspacing='0' cellpadding='0' style='font-size:10px;'>
        <tr>
            <td colspan=5><b></b></td>
        </tr>
        <tr>
            <td colspan=5>&nbsp;</td>
        </tr>

        @foreach ($disarray as $row)
            @php
                $areaid = trim($row['areaid']);
                $areaname = trim($row['areaname']);
                $contyr = trim($row['contyr']);
                $total = floatval($row['total']);
                $total1 = floatval($row['total1']);
                $total2 = floatval($row['total2']);

                $ttotal += $total;
                $ttotal1 += $total1;
                $ttotal2 += $total2;

                $xprint_total += $total;
                $xprint_total1 += $total1;
                $xprint_total2 += $total2;

                if ($total == 0) {
                    $total = '-';
                } else {
                    $total = number_format($total, 2);
                }
                if ($total1 == 0) {
                    $total1 = '-';
                } else {
                    $total1 = number_format($total1, 2);
                }
                if ($total2 == 0) {
                    $total2 = '-';
                } else {
                    $total2 = number_format($total2, 2);
                }
            @endphp

            @if ($areaid != $tempareaid)
                <tr>
                    <td width='450'>$areaname</td>
                    <td width='130' align='center'>{{ $contyr }}</td>
                    <td width='130' align='right'>{{ $total }}</td>
                    <td width='130' align='right'>{{ $total1 }}</td>
                    <td width='130' align='right'>{{ $total2 }}</td>
                </tr>
            @else
                <tr>
                    <td width='450'>&nbsp;</td>
                    <td width='130' align='center'>{{ $contyr }}</td>
                    <td width='130' align='right'>{{ $total }}</td>
                    <td width='130' align='right'>{{ $total1 }}</td>
                    <td width='130' align='right'>{{ $total2 }}</td>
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
            <td width='130'>
                <hr />
            </td>
            <td width='130'>
                <hr />
            </td>
            <td width='130'>
                <hr />
            </td>
        </tr>
        <tr>
            <td width='450'>&nbsp;</td>
            <td width='130' align='right'><b>TOTAL</b></td>
            <td width='130' align='right'><b>{{ $ttotal }}</b></td>
            <td width='130' align='right'><b>{{ $ttotal1 }}</b></td>
            <td width='130' align='right'><b>{{ $ttotal2 }}</b></td>
        </tr>
    </table>
@endif
