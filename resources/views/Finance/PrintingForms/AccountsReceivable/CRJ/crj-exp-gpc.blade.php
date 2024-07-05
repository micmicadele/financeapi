@php
    $gpc = $data['EXPANSION'][0]['GPC_LOT']['BODY'];
@endphp

{{-- subheader --}}
<div style='position:absolute; top:8mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
    AREA: <?php echo $exp_header['area_name']; ?> [EXPANSION]
</div>
<div style='position:absolute; top:12mm; font-size:11px; left:0mm; text-align:left; width:80mm;'>
    <b>BOOK ENTRIES</b>
</div>

<div style='position:absolute; top:12mm; font-size:11px; right:0mm; text-align:right; width:80mm;'>
    <b>OR SOURCE: <?php echo $exp_header['source_name']; ?></b>
</div>
{{-- subheader --}}

<table cellspacing='0' cellpadding='0' border='1'
    style='font-size:11px; border-style: solid; border-width: thin; border-color: black; top:18mm; position: relative; width:100%; height:8mm;'>
    <tr>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            YEAR
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            CASH SALES
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            PCF / VAT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            DEV COST
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            GROSS PROFIT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            DP
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            FP
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT
        </th>
        <th width='120mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT TITLE
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            DEBIT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            CREDIT
        </th>
    </tr>


</table>
{{-- </div> --}}

<table cellspacing='0' cellpadding='0.75'
    style='font-size:11px;  top:15mm; left:0mm; position:relative; width:100%; height:8mm; '>

    @php
        $cntr = 0;
        $total_debit = 0;
        $total_credit = 0;
        $discntr = count($book_entries);
    @endphp
    @foreach ($gpc as $value)
        @php
            $contyear = $value['contyear'];
            $col1 = $value['col1'];
            $col2 = $value['col2'];
            $col3 = $value['col3'];
            $col4 = $value['col4'];
            $col5 = $value['col5'];
            $col6 = $value['col6'];
            $col7 = $value['col7'];
            $col9a = $value['col9a'];
            $coldisc = $value['coldisc'];
            $col8 = $value['col8'];
            $col9 = $value['col9'];
            $col10 = $value['col10'];

            $total_debit += $debit;
            $total_credit += $credit;

            $cntr += 1;
        @endphp
        <tr>
            <td width='20mm' align="left" style="vertical-align: top;">
                {{ $acctcode }}
            </td>
            <td width='120mm' align="left" style="vertical-align: top;">
                {{ $acctname }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($debit) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($credit) }}
            </td>
        </tr>

        @if ($cntr >= $discntr)
            <tr>
                <td width='100%' colspan="4">
                    <hr
                        style=" position: relative;
border: none;
height: 3px;
background: black;" />
                </td>
            </tr>
            <tr style="page-break-after: never;">
                <td width='140mm' colspan="2" align="right"><b>TOTAL:</b></td>
                <td width='20mm' align="right"><b>@php echo $total_debit > 0 ? trim($total_debit) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $total_credit > 0 ? trim($total_credit) : '' @endphp</b></td>
            </tr>
        @endif

        @if ($cntr % 20 == 0)
</table>

<div style="page-break-after: always; "></div>

{{-- subheader --}}
<div style='position:absolute; top:12mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
    AREA: <?php echo $exp_header['area_name']; ?> [EXPANSION]
</div>

<div style='position:absolute; top:12mm; font-size:11px; right:0mm; text-align:right; width:80mm;'>
    <b>OR SOURCE: <?php echo $exp_header['source_name']; ?></b>
</div>
{{-- subheader --}}

<table cellspacing='0' cellpadding='0' border='1'
    style='font-size:11px; border-style: solid; border-width: thin; border-color: black; top:18mm; position: relative; width:100%; height:8mm;'>
    <tr>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT CODE
        </th>
        <th width='120mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT TITLE
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            DEBIT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            CREDIT
        </th>
    </tr>


</table>
{{-- </div> --}}

<table cellspacing='0' cellpadding='0.75'
    style='font-size:11px;  top:15mm; left:0mm; position:relative; width:100%; height:8mm; '>
    @endif
    @endforeach
</table>

{{-- END BOOK ENTRIES --}}
