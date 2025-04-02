<!-- Define header and footer blocks before your content -->
<header>
    <table class="w-full border-bottom
    mb-sm" style="font-size: 14px">
        <td>
            <div class="font-bold uppercase">{{ $header['title'] }}</div>
            <div class="uppercase">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
        </td>
    </table>

    <table class="w-full border border-spacing-none text-xs">
        <tr>
            <th rowspan='2' width='50mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Contract<br />Group
            </th>
            <th rowspan='2' width='20mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Contract<br />Type
            </th>
            <th colspan='7' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Beginning Balance
            </th>
            <th colspan='4' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Cash Receipt Journal
            </th>
            <th rowspan='2' width='20mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Adjustment Entry
            </th>
            <th rowspan='2' width='20mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Cancelled Amount
            </th>
            <th rowspan='2' width='20mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Ending <br /> Balance
            </th>
        </tr>
        <tr>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Forward
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Recall
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Restruc
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Transfer
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Upgrd
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                Downgrd
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>
                SJ
            </th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>Cash</th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>FP</th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>DP</th>
            <th width='15mm' height='16' class="border text-center title-header" bgcolor='#f2f2f2'>Inst</th>
        </tr>
    </table>
</header>
