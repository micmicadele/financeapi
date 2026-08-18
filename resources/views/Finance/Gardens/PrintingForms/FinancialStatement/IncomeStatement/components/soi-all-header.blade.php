

<tr>
    <td colspan="12">
        <table class="w-full border-bottom" style="font-size: 14px">
            <td>
                <div class="font-bold uppercase">{{ $header->title }}</div>
                @if ($count == 0)
                    <div class="uppercase">{{ $header->brloc }}</div>
                    <div style="font-style: italic;">For the period ended
                        {{ date_format(date_create($header->endcutoff), 'F d,Y') }}
                    </div>
                @endif
            </td>
        </table>
    </td>
</tr>

<tr>
    <th class="border" width="20%" colspan="2" rowspan="3">PARTICULARS</th>
    <th class="border" colspan="4">THIS MONTH</th>
    <th class="border" colspan="4">YEAR TO DATE</th>
    <th class="border" colspan="2" style="border-right: 1px solid black;">{{ $header->previousyear }} ACTUAL</th>
</tr>
<tr>
    <th class="border" rowspan="2" width="8%">BUDGET</th>
    <th class="border" rowspan="2" width="8%">ACTUAL</th>
    <th class="border" colspan="2">VARIANCE</th>
    <th class="border" rowspan="2" width="8%">BUDGET</th>
    <th class="border" rowspan="2" width="8%">ACTUAL</th>
    <th class="border" colspan="2">VARIANCE</th>
    <th class="border" rowspan="2" width="8%">THIS MONTH</th>
    <th class="border" rowspan="2" width="8%" width="8%" style="border-right: 1px solid black;">AS OF {{ $header->currentmonth }}</th>
</tr>
<tr>
    <th class="border" width="8%">AMOUNT</th>
    <th class="border" width="8%">PERCENTAGE</th>
    <th class="border" width="8%">AMOUNT</th>
    <th class="border" width="8%">PERCENTAGE</th>
</tr>
<tr>
    <td colspan="12" height="12px"></td>
</tr>
