@if (count($disarray) > 0)
    @php
        $tempempname = '';
        $ttotal = $ttotal1 = $ttotal2 = 0;
        $xprint_total = $xprint_total1 = $xprint_total2 = 0;
        $body_count = count($disarray);
        $row_count = 0;
    @endphp

    <table border=1 style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:27mm; color:#222;">

        @foreach ($disarray as $row)
            @php
                $empname = htmlentities(trim($row['empname']), ENT_QUOTES, 'UTF-8');
                $particulars = htmlentities(trim($row['particulars']), ENT_QUOTES, 'UTF-8');

                if ($row['total'] == 0) {
                    $total = '-';
                } elseif ($row['total'] > 0) {
                    $total = number_format($row['total'], 2);
                } else {
                    $total = '(' . number_format(abs($row['total']), 2) . ')';
                }

                if ($row['total1'] == 0) {
                    $total1 = '-';
                } elseif ($row['total1'] > 0) {
                    $total1 = number_format($row['total1'], 2);
                } else {
                    $total1 = '(' . number_format(abs($row['total1']), 2) . ')';
                }

                if ($row['total2'] == 0) {
                    $total2 = '-';
                } elseif ($row['total2'] > 0) {
                    $total2 = number_format($row['total2'], 2);
                } else {
                    $total2 = '(' . number_format(abs($row['total2']), 2) . ')';
                }

                if ($tempempname != $empname) {
                    $tempempname = $empname;
                } else {
                    $empname = '';
                }

                $ttotal += $row['total'];
                $ttotal1 += $row['total1'];
                $ttotal2 += $row['total2'];

                $xprint_total += $row['total'];
                $xprint_total1 += $row['total1'];
                $xprint_total2 += $row['total2'];

                $char_length = strlen($particulars);

                if ($char_length > 120) {
                    $row_count += 4;
                } elseif ($char_length > 80) {
                    $row_count += 3;
                } elseif ($char_length > 40) {
                    $row_count += 2;
                } else {
                    $row_count++;
                }
            @endphp

            <tr>
                <td width='145'>{{ $empname }}</td>
                <td width='150'>{{ $particulars }}</td>
                <td width='90' align='right'>{{ $total }}</td>
                <td width='90' align='right'>{{ $total1 }} </td>
                <td width='90' align='right'> {{ $total2 }} </td>
            </tr>

            @if ($row_count > 35 && $body_count != 34)
                @include(
                    'Finance.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched-cut',
                    [
                        'header' => $header,
                        'disacctcode' => $disacctcode,
                    ]
                )

                @php
                    $row_count = 0;
                @endphp
            @endif
        @endforeach

        <tr>
            <td colspan=2>&nbsp;</td>
            <td width='90'>
                <hr />
            </td>
            <td width='90'>
                <hr />
            </td>
            <td width='90'>
                <hr />
            </td>
        </tr>
        <tr>
            <td colspan=2><b>TOTAL</b></td>
            <td width='90' align='right'><b>{{ $ttotal != 0 ? number_format($ttotal, 2) : '-' }}</b></td>
            <td width='90' align='right'><b>{{ $ttotal1 != 0 ? number_format($ttotal, 2) : '-' }}</b></td>
            <td width='90' align='right'><b>{{ $ttotal2 != 0 ? number_format($ttotal, 2) : '-' }}</b></td>
        </tr>
    </table>
@endif
