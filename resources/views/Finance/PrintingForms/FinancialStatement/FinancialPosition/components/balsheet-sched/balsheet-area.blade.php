<table cellspacing='0' cellpadding='0' style='font-size:10px;'>
    <tr>
        <td colspan=5><b>REVOLVING AND OPERATING FUND</b></td>
    </tr>
    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>

    @foreach ($disarray1 as $item)
        @php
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
            <td width='25'>&nbsp;</td>
            <td width='558'>{{ $acctname }}</td>
            <td width='130' align='right'>{{ $total }}</td>
            <td width='130' align='right'>{{ $total1 }} </td>
            <td width='130' align='right'>{{ $total2 }}</td>
        </tr>
    @endforeach

    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td colspan=5><b>SAVINGS ACCOUNT</b></td>
    </tr>
    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>

    @foreach ($disarray2 as $row)
        @php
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
            <td width='25'>&nbsp;</td>
            <td width='558'> {{ $acctname }}</td>
            <td width='130' align='right'> {{ $total }}</td>
            <td width='130' align='right'> {{ $total1 }}</td>
            <td width='130' align='right'> {{ $total2 }}</td>
        </tr>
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
        <td width='25'>&nbsp;</td>
        <td width='558'><b>TOTAL</b></td>
        <td width='130' align='right'><b> {{ $ttotal }}</b></td>
        <td width='130' align='right'><b> {{ $ttotal1 }}</b></td>
        <td width='130' align='right'><b> {{ $ttotal2 }}</b></td>
    </tr>

    @php
        $GCHB = $tfund + $tsavings;
        $GCHB1 = $tfund1 + $tsavings1;
        $GCHB2 = $tfund2 + $tsavings2;

        if ($GCHB == 0) {
            $GCHB = '-';
        } else {
            $GCHB = number_format($GCHB, 2);
        }
        if ($GCHB1 == 0) {
            $GCHB1 = '-';
        } else {
            $GCHB1 = number_format($GCHB1, 2);
        }
        if ($GCHB2 == 0) {
            $GCHB2 = '-';
        } else {
            $GCHB2 = number_format($GCHB2, 2);
        }
    @endphp

    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td width='583' colspan=2><b>GROSS CASH ON HAND AND IN BANKS</b></td>
        <td width='130' align='right'><b> {{ $GCHB }}</b></td>
        <td width='130' align='right'><b> {{ $GCHB1 }}</b></td>
        <td width='130' align='right'><b> {{ $GCHB2 }}</b></td>
    </tr>

    @php
        $ttotal = $ttotal1 = $ttotal2 = 0;
    @endphp

    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td colspan=5><b>CURRENT ACCOUNT</b></td>
    </tr>
    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>

    @foreach ($disarray3 as $item)
        @php
            $acctcode = trim($row['acctcode']);
            $acctname = trim($row['acctname']);
            $total = floatval($row['total']);
            $total1 = floatval($row['total1']);
            $total2 = floatval($row['total2']);

            $ttotal += $total;
            $ttotal1 += $total1;
            $ttotal2 += $total2;

            $tcurrent += $total;
            $tcurrent1 += $total1;
            $tcurrent2 += $total2;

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
            <td width='25'>&nbsp;</td>
            <td width='558'> {{ $acctname }}</td>
            <td width='130' align='right'> {{ $total }}</td>
            <td width='130' align='right'> {{ $total1 }}</td>
            <td width='130' align='right'> {{ $total2 }}</td>
        </tr>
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
        <td width='25'>&nbsp;</td>
        <td width='558'><b>TOTAL</b></td>
        <td width='130' align='right'><b> {{ $ttotal }}</b></td>
        <td width='130' align='right'><b> {{ $ttotal1 }}</b></td>
        <td width='130' align='right'><b> {{ $ttotal2 }}</b></td>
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
        } else {
            $NCB = number_format($NCB, 2);
        }
        if ($NCB1 == 0) {
            $NCB1 = '-';
        } else {
            $NCB1 = number_format($NCB1, 2);
        }
        if ($NCB2 == 0) {
            $NCB2 = '-';
        } else {
            $NCB2 = number_format($NCB2, 2);
        }
    @endphp

    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td width='583' colspan=2><b>NET CASH IN BANKS</b></td>
        <td width='130' align='right'><b> {{ $NCB }}</b></td>
        <td width='130' align='right'><b> {{ $NCB1 }}</b></td>
        <td width='130' align='right'><b> {{ $NCB2 }}</b></td>
    </tr>

    @php
        if ($TCHB == 0) {
            $TCHB = '-';
        } else {
            $TCHB = number_format($TCHB, 2);
        }
        if ($TCHB1 == 0) {
            $TCHB1 = '-';
        } else {
            $TCHB1 = number_format($TCHB1, 2);
        }
        if ($TCHB2 == 0) {
            $TCHB2 = '-';
        } else {
            $TCHB2 = number_format($TCHB2, 2);
        }
    @endphp

    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td colspan=5>&nbsp;</td>
    </tr>
    <tr>
        <td width='583' colspan=2><b>TOTAL CASH ON HAND AND IN BANKS</b></td>
        <td width='130' align='right'><b> {{ $TCHB }}</b></td>
        <td width='130' align='right'><b> {{ $TCHB1 }}</b></td>
        <td width='130' align='right'><b> {{ $TCHB2 }}</b></td>
    </tr>
    <tr>
        <td width='25'>&nbsp;</td>
        <td width='558'>&nbsp;</td>
        <td align='center' style='border-top: 4px double #333;'></td>
        <td align='center' style='border-top: 4px double #333;'></td>
        <td align='center' style='border-top: 4px double #333;'></td>
    </tr>
</table>
