<tr>
    <td colspan="7">
        <table class="w-full border-bottom" style="font-size: 14px">
            <td>
                <div class="font-bold uppercase">{{ $header['title'] }}</div>
                @if ($page_count == 0)
                    <div class="uppercase">{{ $header['branch_details'] }}</div>
                    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
                @endif
            </td>
        </table>
    </td>
</tr>
<tr>
    <td colspan="7" height="10"></td>
</tr>

<tr>
    <th class="border" rowspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">
        CONTRACT NUMBER</th>
    <th class="border" colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">SL
    </th>
    <th class="border" colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">
        CRM
    </th>
    <th class="border" colspan='2' width='180' height='20' style="text-align:center; vertical-align:middle;">
        DIFFERENCE</th>
</tr>
<tr>
    <th class="border" width='68' height='16' style="text-align:center; vertical-align:middle;">LOT / EPI</th>
    <th class="border" width='68' height='16' style="text-align:center; vertical-align:middle;">PLAN</th>
    <th class="border" width='68' height='16' style="text-align:center; vertical-align:middle;">LOT / EPI</th>
    <th class="border" width='68' height='16' style="text-align:center; vertical-align:middle;">PLAN</th>
    <th class="border" width='68' height='16' style="text-align:center; vertical-align:middle;">LOT / EPI</th>
    <th class="border" width='68' height='16' style="text-align:center; vertical-align:middle;">PLAN</th>
</tr>
