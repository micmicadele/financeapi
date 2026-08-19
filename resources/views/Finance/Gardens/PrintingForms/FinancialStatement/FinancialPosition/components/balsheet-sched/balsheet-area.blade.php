@php
    $ttotal = $ttotal1 = $ttotal2 = 0;
    $tfund = $tfund1 = $tfund2 = 0;
    $tsavings = $tsavings1 = $tsavings2 = 0;
    $tcurrent = $tcurrent1 = $tcurrent2 = 0;

    $disarray1_count = count($disarray1);
    $disarray2_count = count($disarray2);
    $disarray3_count = count($disarray3);

    $body_count = $disarray1_count + $disarray2_count + $disarray3_count;
@endphp

{{-- REVOLVING AND OPERATING FUND --}}
<table style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:27mm; color:#222;">
    <tr>
        <td colspan=4>&nbsp;<b>REVOLVING AND OPERATING FUND</b></td>
    </tr>
    <tr>
        <td colspan="4" height="4"></td>
    </tr>

    @php $row_count = 0; @endphp

    @foreach ($disarray1 as $row)
        @php
            $row_count++;
            $acctcode = trim($row['acctcode']);
            $acctname = trim($row['acctname']);
            $total = floatval($row['total']);
            $total1 = floatval($row['total1']);
            $total2 = floatval($row['total2']);

            $ttotal += $total;
            $ttotal1 += $total1;
            $ttotal2 += $total2;

            $tfund += $total;
            $tfund1 += $total1;
            $tfund2 += $total2;

            if ($total == 0) {
                $total = '-';
            } elseif ($total > 0) {
                $total = number_format($total, 2);
            } else {
                $total = '(' . number_format(abs($total), 2) . ')';
            }
            if ($total1 == 0) {
                $total1 = '-';
            } elseif ($total1 > 0) {
                $total1 = number_format($total1, 2);
            } else {
                $total = '(' . number_format(abs($total), 2) . ')';
            }
            if ($total2 == 0) {
                $total2 = '-';
            } elseif ($total2 > 0) {
                $total2 = number_format($total2, 2);
            } else {
                $total2 = '(' . number_format(abs($total2), 2) . ')';
            }
        @endphp


        <tr>
            <td width='180' align='left'>&nbsp;&nbsp;{{ $acctname }}</td>
            <td width='80' align='right'>{{ $total }}</td>
            <td width='80' align='right'>{{ $total1 }} </td>
            <td width='80' align='right'>{{ $total2 }} </td>
        </tr>

        @if ($row_count > 33 && $body_count != 32)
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
        $dispttotal = $ttotal;
        $dispttotal1 = $ttotal1;
        $dispttotal2 = $ttotal2;
        $ttotal = $ttotal1 = $ttotal2 = 0;

        if ($dispttotal == 0) {
            $dispttotal = '-';
        } elseif ($dispttotal > 0) {
            $dispttotal = number_format($dispttotal, 2);
        } else {
            $dispttotal = '(' . number_format(abs($dispttotal), 2) . ')';
        }
        if ($dispttotal1 == 0) {
            $dispttotal1 = '-';
        } elseif ($dispttotal1 > 0) {
            $dispttotal1 = number_format($dispttotal1, 2);
        } else {
            $dispttotal1 = '(' . number_format(abs($dispttotal1), 2) . ')';
        }
        if ($dispttotal2 == 0) {
            $dispttotal2 = '-';
        } elseif ($dispttotal2 > 0) {
            $dispttotal2 = number_format($dispttotal2, 2);
        } else {
            $dispttotal2 = '(' . number_format(abs($dispttotal2), 2) . ')';
        }
    @endphp

    <tr>
        <td colspan="4" height="4"></td>
    </tr>
    <tr>
        <td width='185'><b>TOTAL</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $dispttotal }}</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $dispttotal1 }}</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;">
            <b>{{ $dispttotal2 }}</b>
        </td>
    </tr>

    {{-- SAVINGS ACCOUNT --}}
    <tr>
        <td colspan="4" height="4">&nbsp;</td>
    </tr>

    <tr>
        <td colspan=4><b>&nbsp;SAVINGS ACCOUNT</b></td>
    </tr>

    <tr>
        <td colspan="4" height=4></td>
    </tr>

    @foreach ($disarray2 as $row)
        @php
            $row_count++;
            $acctcode = trim($row['acctcode']);
            $acctname = trim($row['acctname']);
            $total = floatval($row['total']);
            $total1 = floatval($row['total1']);
            $total2 = floatval($row['total2']);

            $ttotal += $total;
            $ttotal1 += $total1;
            $ttotal2 += $total2;

            $tsavings += $total;
            $tsavings1 += $total1;
            $tsavings2 += $total2;

            if ($total == 0) {
                $total = '-';
            } elseif ($total > 0) {
                $total = number_format($total, 2);
            } else {
                $total = '(' . number_format(abs($total), 2) . ')';
            }
            if ($total1 == 0) {
                $total1 = '-';
            } elseif ($total1 > 0) {
                $total1 = number_format($total1, 2);
            } else {
                $total1 = '(' . number_format(abs($total1), 2) . ')';
            }
            if ($total2 == 0) {
                $total2 = '-';
            } elseif ($total2 > 0) {
                $total2 = number_format($total2, 2);
            } else {
                $total2 = '(' . number_format(abs($total2), 2) . ')';
            }
        @endphp

        <tr>
            <td width='180' align='left'> &nbsp;&nbsp;{{ $acctname }}</td>
            <td width='80' align='right'> {{ $total }}</td>
            <td width='80' align='right'> {{ $total1 }}</td>
            <td width='80' align='right'> {{ $total2 }}</td>
        </tr>

        @if ($row_count > 33 && $body_count != 32)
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
        $dispttotal = $ttotal;
        $dispttotal1 = $ttotal1;
        $dispttotal2 = $ttotal2;
        $ttotal = $ttotal1 = $ttotal2 = 0;

        if ($dispttotal == 0) {
            $dispttotal = '-';
        } elseif ($dispttotal > 0) {
            $dispttotal = number_format($dispttotal, 2);
        } else {
            $dispttotal = '(' . number_format(abs($dispttotal), 2) . ')';
        }
        if ($dispttotal1 == 0) {
            $dispttotal1 = '-';
        } elseif ($dispttotal1 > 0) {
            $dispttotal1 = number_format($dispttotal1, 2);
        } else {
            $dispttotal1 = '(' . number_format(abs($dispttotal1), 2) . ')';
        }
        if ($dispttotal2 == 0) {
            $dispttotal2 = '-';
        } elseif ($dispttotal2 > 0) {
            $dispttotal2 = number_format($dispttotal2, 2);
        } else {
            $dispttotal2 = '(' . number_format(abs($dispttotal2), 2) . ')';
        }
    @endphp

    <tr>
        <td colspan="4" height="4"></td>
    </tr>
    <tr>
        <td width='185'><b>TOTAL</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $dispttotal }}</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $dispttotal1 }}</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $dispttotal2 }}</b></td>
    </tr>

    @php
        $GCHB = $tfund + $tsavings;
        $GCHB1 = $tfund1 + $tsavings1;
        $GCHB2 = $tfund2 + $tsavings2;

        if ($GCHB == 0) {
            $GCHB = '-';
        } elseif ($GCHB > 0) {
            $GCHB = number_format($GCHB, 2);
        } else {
            $GCHB = '(' . number_format(abs($GCHB), 2) . ')';
        }
        if ($GCHB1 == 0) {
            $GCHB1 = '-';
        } elseif ($GCHB1 > 0) {
            $GCHB1 = number_format($GCHB1, 2);
        } else {
            $GCHB1 = '(' . number_format(abs($GCHB1), 2) . ')';
        }
        if ($GCHB2 == 0) {
            $GCHB2 = '-';
        } elseif ($GCHB2 > 0) {
            $GCHB2 = number_format($GCHB2, 2);
        } else {
            $GCHB2 = '(' . number_format(abs($GCHB2), 2) . ')';
        }
    @endphp

    <tr>
        <td colspan="4" height="4"></td>
    </tr>

    <tr>
        <td width='180' align='left'><b>&nbsp;GROSS CASH ON HAND AND IN BANKS</b></td>
        <td width='80' align='right'><b> {{ $GCHB }}</b></td>
        <td width='80' align='right'><b> {{ $GCHB1 }}</b></td>
        <td width='80' align='right'><b> {{ $GCHB2 }}</b></td>
    </tr>

    <tr>
        <td colspan="4">&nbsp;</td>
    </tr>

    @php
        $ttotal = $ttotal1 = $ttotal2 = 0;
    @endphp

    {{-- CURRENT ACCOUNT --}}
    <tr>
        <td colspan="4">&nbsp;<b>CURRENT ACCOUNT</b></td>
    </tr>

    <tr>
        <td colspan="4" height="4"> </td>
    </tr>

    @foreach ($disarray3 as $item)
        @php
            $row_count++;
            $acctcode = trim($item['acctcode']);
            $acctname = trim($item['acctname']);
            $total = floatval($item['total']);
            $total1 = floatval($item['total1']);
            $total2 = floatval($item['total2']);

            $ttotal += $total;
            $ttotal1 += $total1;
            $ttotal2 += $total2;

            $tcurrent += $total;
            $tcurrent1 += $total1;
            $tcurrent2 += $total2;

            if ($total == 0) {
                $total = '-';
            } elseif ($total > 0) {
                $total = number_format($total, 2);
            } else {
                $total = '(' . number_format(abs($total), 2) . ')';
            }
            if ($total1 == 0) {
                $total1 = '-';
            } elseif ($total1 > 0) {
                $total1 = number_format($total1, 2);
            } else {
                $total1 = '(' . number_format(abs($total1), 2) . ')';
            }
            if ($total2 == 0) {
                $total2 = '-';
            } elseif ($total2 > 0) {
                $total2 = number_format($total2, 2);
            } else {
                $total2 = '(' . number_format(abs($total2), 2) . ')';
            }
        @endphp

        <tr>
            <td width='185'> &nbsp;&nbsp;{{ $acctname }}</td>
            <td width='80' align='right'> {{ $total }}</td>
            <td width='80' align='right'> {{ $total1 }}</td>
            <td width='80' align='right'> {{ $total2 }}</td>
        </tr>

        @if ($row_count > 33 && $body_count != 32)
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
        } elseif ($ttotal > 0) {
            $ttotal = number_format($ttotal, 2);
        } else {
            $ttotal = '(' . number_format(abs($ttotal), 2) . ')';
        }
        if ($ttotal1 == 0) {
            $ttotal1 = '-';
        } elseif ($ttotal1 > 0) {
            $ttotal1 = number_format($ttotal1, 2);
        } else {
            $ttotal1 = '(' . number_format(abs($ttotal1), 2) . ')';
        }
        if ($ttotal2 == 0) {
            $ttotal2 = '-';
        } elseif ($ttotal2 > 0) {
            $ttotal2 = number_format($ttotal2, 2);
        } else {
            $ttotal2 = '(' . number_format(abs($ttotal2), 2) . ')';
        }
    @endphp

    <tr>
        <td colspan="4" height="4"></td>
    </tr>
    <tr>
        <td width='185'><b>TOTAL</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $ttotal == 0 ? '-' : $ttotal }}</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $ttotal1 == 0 ? '-' : $ttotal1 }}</b></td>
        <td width='80' align='right' style="border-top: 1px solid black;"><b>
                {{ $ttotal2 == 0 ? '-' : $ttotal2 }}</b></td>
    </tr>

    <tr>
        <td colspan="4" height="4"></td>
    </tr>

    @php
        $NCB = $tsavings + $tcurrent;
        $NCB1 = $tsavings1 + $tcurrent1;
        $NCB2 = $tsavings2 + $tcurrent2;

        $TCHB = $tfund + $NCB;
        $TCHB1 = $tfund1 + $NCB1;
        $TCHB2 = $tfund2 + $NCB2;

        if ($NCB == 0) {
            $NCB = '-';
        } elseif ($NCB > 0) {
            $NCB = number_format($NCB, 2);
        } else {
            $NCB = '(' . number_format(abs($NCB), 2) . ')';
        }
        if ($NCB1 == 0) {
            $NCB1 = '-';
        } elseif ($NCB1 > 0) {
            $NCB1 = number_format($NCB1, 2);
        } else {
            $NCB1 = '(' . number_format(abs($NCB1), 2) . ')';
        }
        if ($NCB2 == 0) {
            $NCB2 = '-';
        } elseif ($NCB2 > 0) {
            $NCB2 = number_format($NCB2, 2);
        } else {
            $NCB2 = '(' . number_format(abs($NCB2), 2) . ')';
        }
    @endphp

    <tr>
        <td colspan="4" height="4"></td>
    </tr>
    <tr>
        <td width='185'><b>NET CASH IN BANKS</b></td>
        <td width='80' align='right'><b> {{ $NCB }}</b></td>
        <td width='80' align='right'><b> {{ $NCB1 }}</b></td>
        <td width='80' align='right'><b> {{ $NCB2 }}</b></td>
    </tr>

    @php
        if ($TCHB == 0) {
            $TCHB = '-';
        } elseif ($TCHB > 0) {
            $TCHB = number_format($TCHB, 2);
        } else {
            $TCHB = '(' . number_format(abs($TCHB), 2) . ')';
        }
        if ($TCHB1 == 0) {
            $TCHB1 = '-';
        } elseif ($TCHB1 > 0) {
            $TCHB1 = number_format($TCHB1, 2);
        } else {
            $TCHB1 = '(' . number_format(abs($TCHB1), 2) . ')';
        }
        if ($TCHB2 == 0) {
            $TCHB2 = '-';
        } elseif ($TCHB2 > 0) {
            $TCHB2 = number_format($TCHB2, 2);
        } else {
            $TCHB2 = '(' . number_format(abs($TCHB2), 2) . ')';
        }
    @endphp

    <tr>
        <td colspan="4" height="4"></td>
    </tr>
    <tr>
        <td width='185'><b>&nbsp;TOTAL CASH ON HAND AND IN BANKS</b></td>
        <td width='80' align='right'><b> {{ $TCHB == 0 ? '-' : $TCHB }}</b></td>
        <td width='80' align='right'><b> {{ $TCHB1 == 0 ? '-' : $TCHB1 }}</b></td>
        <td width='80' align='right'><b> {{ $TCHB2 == 0 ? '-' : $TCHB2 }}</b></td>
    </tr>
    <tr>
        <td width='185'>&nbsp;</td>
        <td align='center' style='border-top: 4px double #333;'></td>
        <td align='center' style='border-top: 4px double #333;'></td>
        <td align='center' style='border-top: 4px double #333;'></td>
    </tr>
</table>
