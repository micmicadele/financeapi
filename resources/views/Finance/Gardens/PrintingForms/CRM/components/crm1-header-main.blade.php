<tr>
    <td colspan="17">
        <table class="w-full border-bottom" style="font-size: 14px">
            <td>
                <div class="font-bold uppercase">{{ $header['title'] }}</div>
                @if ($page_count == 0)
                    <div class="uppercase">{{ $header['branch_details']->BusName }}</div>
                    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
                @endif
            </td>
        </table>
    </td>
</tr>

<tr>
    <th rowspan='2' width='23mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Contract<br />Numbers
    </th>
    <th rowspan='2' width='23mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Contract<br />Date
    </th>
    <th colspan='7' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Beginning Balance
    </th>
    <th colspan='4' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Cash Receipt Journal
    </th>
    <th rowspan='2' width='23mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Adjustment Entry
    </th>
    <th rowspan='2' width='23mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Cancelled Amount
    </th>
    <th rowspan='2' width='23mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Ending Balance
    </th>
    <th rowspan='2' width='23mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Remarks
    </th>
</tr>
<tr>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Forward
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Recall
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Restruc
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Transfer
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Upgrd
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        Downgrd
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>
        SJ
    </th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>Cash</th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>FP</th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>DP</th>
    <th width='15mm' height='16' class="text-center border" bgcolor='#f2f2f2'>Inst</th>
</tr>
