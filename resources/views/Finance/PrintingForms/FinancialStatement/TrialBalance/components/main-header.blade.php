<header>
    <table class="w-full border-bottom" style="font-size: 18px">
        {{-- <td width="6%">
            <img src="eg_icon.png" width=70 height=70 />
        </td> --}}
        <td>
            <div class="font-bold uppercase">{{ $header['title'] }}</div>
            <div class="uppercase">{{ $header['branch_details'] }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
        </td>
    </table>

    <table class="w-full border-spacing-none text-xs my-xs">
        <tr>
            <th class="border" width="16%" rowspan="2">ACCOUNT TITLE</th>
            <th class="border" colspan="2">BEGINNING BALANCE</th>
            <th class="border" colspan="2">CRJ</th>
            <th class="border" colspan="2">CRB</th>
            <th class="border" colspan="2">SJ</th>
            <th class="border" colspan="2">VRB</th>
            <th class="border" colspan="2">JV</th>
            <th class="border" colspan="2">ENDING BALANCE</th>
        </tr>
        <tr>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
            <th class="border" width="6%">DEBIT</th>
            <th class="border" width="6%">CREDIT</th>
        </tr>
    </table>
</header>
