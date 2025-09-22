<tr>
    <td colspan="17">
        <table class="w-full border-bottom" style="font-size: 14px">
            <td>
                <div class="font-bold uppercase">{{ $header['title'] }}</div>
                @if ($page_count == 0)
                    <div class="uppercase">{{ $header['branch_details']->BrLoc }}</div>
                    <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
                @endif
            </td>
        </table>
    </td>
</tr>

<tr>
    <td colspan="17" height='7'></td>
</tr>

<tr>
    <th rowspan='2' width='21mm' height='16' class="text-center border">
        Contract<br />Number
    </th>
    <th rowspan='2' width='21mm' height='16' class="text-center border">
        Contract<br />Date
    </th>
    <th colspan='7' height='16' class="text-center border">
        Beginning Balance
    </th>
    <th colspan='4' height='16' class="text-center border">
        Cash Receipt Journal
    </th>
    <th rowspan='2' width='21mm' height='16' class="text-center border">
        Adjustment Entry
    </th>
    <th rowspan='2' width='21mm' height='16' class="text-center border">
        Cancelled Amount
    </th>
    <th rowspan='2' width='21mm' height='16' class="text-center border">
        Ending Balance
    </th>
    <th rowspan='2' width='21mm' height='16' class="text-center border">
        Remarks
    </th>
</tr>
<tr>
    <th width='16mm' height='16' class="text-center border">Forward</th>
    <th width='16mm' height='16' class="text-center border">Recall</th>
    <th width='16mm' height='16' class="text-center border">Restruc</th>
    <th width='16mm' height='16' class="text-center border">Transfer</th>
    <th width='16mm' height='16' class="text-center border">Upgrd</th>
    <th width='16mm' height='16' class="text-center border">Downgrd</th>
    <th width='16mm' height='16' class="text-center border">SJ</th>
    <th width='16mm' height='16' class="text-center border">Cash</th>
    <th width='16mm' height='16' class="text-center border">FP</th>
    <th width='16mm' height='16' class="text-center border">DP</th>
    <th width='16mm' height='16' class="text-center border">Inst</th>
</tr>
<tr>
    <td colspan="17" height='5'></td>
</tr>
