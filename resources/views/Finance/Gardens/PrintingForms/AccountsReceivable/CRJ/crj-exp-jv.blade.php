@php
    $jv_01_head = $data['JV']['01']['HEAD'];
    $jv_01_body = $data['JV']['01']['BODY'];
    $jv_03_head = $data['JV']['03']['HEAD'];
    $jv_03_body = $data['JV']['03']['BODY'];
@endphp

{{-- subheader --}}
<div style='position:absolute; top:12mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
    JV # <?php echo $jv_01_head['jv_no']; ?>
</div>
{{-- subheader --}}

<table cellspacing='0' cellpadding='0' border='1'
    style='font-size:11px; border-style: solid; border-width: thin; border-color: black; top:18mm; position: relative; width:100%; height:8mm;'>
    <tr>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT CODE
        </th>
        <th width='120mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT NAME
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
        $discntr = count($jv_01_body);
    @endphp
    @foreach ($jv_01_body as $value)
        @php
            $acctcode = $value['acctcode'];
            $acctname = $value['acctname'];
            $debit = $value['debit'];
            $credit = $value['credit'];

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
                <td width='20mm' align="right"><b>@php echo $total_debit > 0 ? trim(number_format($total_debit, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $total_credit > 0 ? trim(number_format($total_credit, 2)) : '' @endphp</b></td>
            </tr>
        @endif
    @endforeach
</table>



{{-- subheader --}}
<div style='position:relative; top:17mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
    JV # <?php echo $jv_03_head['jv_no']; ?>
</div>
{{-- subheader --}}

<table cellspacing='0' cellpadding='0' border='1'
    style='font-size:11px; border-style: solid; border-width: thin; border-color: black; top:18mm; position: relative; width:100%; height:8mm;'>
    <tr>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT CODE
        </th>
        <th width='120mm' style="text-align:center" bgcolor='#C0C0C0'>
            ACCOUNT NAME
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
        $discntr = count($jv_03_body);
    @endphp
    @foreach ($jv_03_body as $value)
        @php
            $acctcode = $value['acctcode'];
            $acctname = $value['acctname'];
            $debit = $value['debit'];
            $credit = $value['credit'];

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
                <td width='20mm' align="right"><b>@php echo $total_debit > 0 ? trim(number_format($total_debit, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $total_credit > 0 ? trim(number_format($total_credit, 2)) : '' @endphp</b></td>
            </tr>
        @endif
    @endforeach
</table>

