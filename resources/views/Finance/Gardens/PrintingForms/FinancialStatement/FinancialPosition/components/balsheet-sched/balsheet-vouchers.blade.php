<table border=1 style="font-size:10px; position:relative; width:100%; height:7mm; left:0mm; top:27mm; color:#222;">
    @php
        $tempareaid = '';
        $ttotal = $ttotal1 = $ttotal2 = 0;
        $row_count = 0;
        $body_count = count($disarray);
        $xprint_total = $xprint_total1 = $xprint_total2 = 0;
    @endphp

    @foreach ($disarray as $row)
        @php
            $row_count++;
            $dvnumber = trim($row['dvnumber']);
            $dvdate = trim($row['dvdate']);
            $payee = trim($row['payee']);
            $total = floatval($row['credit1']);
            $total1 = floatval($row['credit2']);

            $total2 = $total - $total1;

            $ttotal += $total;
            $ttotal1 += $total1;
            $ttotal2 += $total2;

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

        <tr>
            <td width='70' height='20' align='center'>{{ $dvdate }}</td>
            <td width='70' height='20' align='center'>{{ $dvnumber }}</td>
            <td width='200' height='20'>{{ $payee }}</td>
            <td width='60' height='20' align='right'>{{ $total }}</td>
            <td width='60' height='20' align='right'>{{ $total1 }} </td>
            <td width='60' height='20' align='right'>{{ $total2 }} {{ $row_count }}</td>
        </tr>

        @if ($row_count > 24 && $body_count != 23)
            @include(
                'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched-cut',
                [
                    'header' => $header,
                    'disacctcode' => $disacctcode,
                ]
            )
            @php $row_count = 0; @endphp
        @endif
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
        <td colspan="6" height="4"></td>
    </tr>

    <tr>
        <td colspan="3" align="right"><b>TOTAL: </b></td>
        <td width='60' height='20' align='right'><b>{{ $ttotal }}</b></td>
        <td width='60' height='20' align='right'><b>{{ $ttotal1 }}</b></td>
        <td width='60' height='20' align='right'><b>{{ $ttotal2 }}</b></td>
    </tr>
</table>
