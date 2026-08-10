<!-- Define header and footer blocks before your content -->
<header>
    <table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
        <tr>
            <td>
                <div style="font-weight: bold; text-transform: uppercase;">{{ $header['branch_details'] }}</div>
                <div style="text-transform: uppercase;">{{ $header['title'] }}</div>
            </td>
            <td style="text-align: right; font-size: 12px; vertical-align: bottom;">
                As of {{ $header['as_of_date'] }}
            </td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: right; font-size: 12px; vertical-align: bottom;">
                (With comparative figures as of {{ $header['comparative_as_of'] }})
            </td>
        </tr>
    </table>

    <table border=1 style='font-size:12px; color:#222; width:100%; margin-top: 4px;'>
        <tr>
            <th width='240' height='20' style='text-align:center; background-color: #C0C0C0;'>
                LIABILITIES AND SHAREHOLDERS EQUITY
            </th>
            <th width='80' height='20' style='text-align:center; background-color: #C0C0C0;'>
                {{ $header['start_period'] }}
            </th>
            <th width='80' height='20' style='text-align:center; background-color: #C0C0C0;'>
                {{ $header['end_period'] }}
            </th>
            <th width='80' height='20' style='text-align:center; background-color: #C0C0C0;'>
                INCREASE <br /> (DECREASE)
            </th>
        </tr>
    </table>
</header>
