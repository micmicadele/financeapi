<table style="font-size: 12px; width: 100%">
    <tr>
        <td colspan=2>
            <img src="{{ $logo }}"
                {{ $header->branch->logo_size ? $header->branch->logo_size : 'width="auto" height="50px"' }}
                width="auto" height="50px" />
        </td>
    </tr>
    <tr>
        <td style="width: 75%">
            <div style="text-transform: uppercase;">{{ trim($header->branch->BrAddress) }}</div>
            <div style="font-weight: bold; text-transform: uppercase;">REPLENISHMENT OF PETTY CASH FUND
            </div>
        </td>
        <td>
            <div><b> NO. {{ trim($header->rrfnum) }}</b></div>
        </td>
    </tr>
</table>

<table width="100%" style="font-size:10px; table-layout: fixed; border:1px solid black">
    <tr style="line-height: 1.2">
        <th height="11mm" width="10mm" style="text-align: center; border:1px solid black">
            PCV No.
        </th>
        @for ($k = 1; $k <= $cols; $k++)
            <th width="{{ [10, 10, 25, 50][$k - 1] ?? 100 }}mm" style="text-align: center; border:1px solid black">
                {{ $mytable[0][$k] }}
            </th>
        @endfor
    </tr>
</table>
