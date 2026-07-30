<!-- Define header and footer blocks before your content -->
<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <tr>
            <td>
                <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
                <div style="text-transform: uppercase;">{{ $header['branch_details'] }}</div>
            </td>
            <td style="text-align: right; font-size: 12px; vertical-align: bottom;">
                As of {{ $header['as_of_date'] }}
            </td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: right; font-size: 12px; vertical-align: bottom;">
                <br>
                (With comparative figures as of {{ $header['comparative_as_of'] }})
            </td>
        </tr>
    </table>

    <div style="position:absolute; width:100%; height:7mm; left:0mm; top:25mm;">

        <table border=1 style='font-size:12px; color:#222; width:100%;'>
            <tr>
                <th width='240' height='20' style='text-align:center'>
                    LIABILITIES AND SHAREHOLDERS EQUITY
                </th>
                <th width='80' height='20' style='text-align:center'>
                    {{ $header['start_period'] }}
                </th>
                <th width='80' height='20' style='text-align:center'>
                    {{ $header['end_period'] }}
                </th>
                <th width='80' height='20' style='text-align:center'>
                    INCREASE <br /> (DECREASE)
                </th>
            </tr>
        </table>
    </div>
</header>
