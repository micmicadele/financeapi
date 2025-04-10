<tr>
    <td colspan="13">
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
    <th class="border text-center title-header" rowspan='2' width='12%' height='16'>
        Contract<br />Number
    </th>
    <th class="border text-center title-header" rowspan='2' width='12%' height='16'>
        Contract<br />Date
    </th>
    <th class="border text-center title-header" colspan='3' height='16'>
        Beginning Balance
    </th>
    <th class="border text-center title-header" colspan='4' height='16'>
        Cash Receipt Journal
    </th>
    <th class="border text-center title-header" rowspan='2' width='7%' height='16'>
        Adjustment Entry
    </th>
    <th class="border text-center title-header" rowspan='2' width='7%' height='16'>
        Cancelled Amount
    </th>
    <th class="border text-center title-header" rowspan='2' width='7%' height='16'>
        Ending Balance
    </th>
    <th class="border text-center title-header" rowspan='2' width='13%' height='16'>
        Remarks
    </th>
</tr>
<tr>
    <th class="border text-center title-header" width='6%' height='16'>
        Forward
    </th>
    <th class="border text-center title-header" width='6%' height='16'>
        Recall
    </th>
    <th class="border text-center title-header" width='6%' height='16'>
        SJ
    </th>
    <th class="border text-center title-header" width='6%' height='16'>
        Cash
    </th>
    <th class="border text-center title-header" width='6%' height='16'>
        FP
    </th>
    <th class="border text-center title-header" width='6%' height='16'>
        DP
    </th>
    <th class="border text-center title-header" width='6%' height='16'>
        Inst
    </th>
</tr>

<tr>
    <td colspan="17" height="7"></td>
</tr>
