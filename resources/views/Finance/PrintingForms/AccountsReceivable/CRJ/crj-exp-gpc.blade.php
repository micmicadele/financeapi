@php
    $gpc = $data['EXPANSION'][0]['GPC_LOT']['BODY'];

    $scontyear = 0;
    $scol1 = 0;
    $scol2 = 0;
    $scol3 = 0;
    $scol4 = 0;
    $scol5 = 0;
    $scol6 = 0;
    $scol7 = 0;
    $scol9a = 0;
    $scoldisc = 0;
    $scol8 = 0;
    $scol9 = 0;
    $scol10 = 0;

    $tcontyear = 0;
    $tcol1 = 0;
    $tcol2 = 0;
    $tcol3 = 0;
    $tcol4 = 0;
    $tcol5 = 0;
    $tcol6 = 0;
    $tcol7 = 0;
    $tcol9a = 0;
    $tcoldisc = 0;
    $tcol8 = 0;
    $tcol9 = 0;
    $tcol10 = 0;
@endphp

{{-- subheader --}}
<div style='position:absolute; top:8mm; font-size:11px; left:0mm; text-align:left; width:120mm;'>
    AREA: <?php echo $exp_header['area_name']; ?> [EXPANSION]
</div>
<div style='position:absolute; top:12mm; font-size:11px; left:0mm; text-align:left; width:80mm;'>
    <b>GROSS PROFIT COMPUTATION - LOT</b>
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
            MI
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            TOTAL
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            DISC
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            PCF / VAT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            GPR
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            GROSS PROFIT
        </th>
    </tr>


</table>
{{-- </div> --}}

<table cellspacing='0' cellpadding='0.75'
    style='font-size:11px;  top:22mm; left:0mm; position:relative; width:100%; height:8mm; '>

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

            $cntr += 1;

            $scol1 += $col1;
            $scol2 += $col2;
            $scol3 += $col3;
            $scol4 += $col4;
            $scol5 += $col5;
            $scol6 += $col6;
            $scol7 += $col7;
            $scol9a += $col9a;
            $scoldisc += $coldisc;
            $scol8 += $col8;
            $scol9 += $col9;
            $scol10 += $col10;

            $tcol1 += $col1;
            $tcol2 += $col2;
            $tcol3 += $col3;
            $tcol4 += $col4;
            $tcol5 += $col5;
            $tcol6 += $col6;
            $tcol7 += $col7;
            $tcol9a += $col9a;
            $tcoldisc += $coldisc;
            $tcol8 += $col8;
            $tcol9 += $col9;
            $tcol10 += $col10;
        @endphp
        <tr>
            <td width='20mm' align="center" style="vertical-align: top;">
                {{ $contyear }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col1) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col2) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col3) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col4) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col5) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col6) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col7) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col9a) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($coldisc) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col8) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col9) }}
            </td>
            <td width='20mm' align="right" style="vertical-align: top;">
                {{ my_number_format($col10) }}
            </td>
        </tr>

        {{-- Sub total --}}
        @if (true)
            <tr>
                <td width='100%' colspan="13">
                    <hr
                        style=" position: relative;
                                border: none;
                                height: 3px;
                                background: black;" />
                </td>
            </tr>
            <tr style="page-break-after: never;">
                <td width='20mm' align="right"><b>SUB-TOTAL:</b></td>
                <td width='20mm' align="right"><b>@php echo $scol1 > 0 ? trim(number_format($scol1, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol2 > 0 ? trim(number_format($scol2, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol3 > 0 ? trim(number_format($scol3, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol4 > 0 ? trim(number_format($scol4, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol5 > 0 ? trim(number_format($scol5, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol6 > 0 ? trim(number_format($scol6, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol7 > 0 ? trim(number_format($scol7, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol9a > 0 ? trim(number_format($scol9a, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scoldisc > 0 ? trim(number_format($scoldisc, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol8 > 0 ? trim(number_format($scol8, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol9 > 0 ? trim(number_format($scol9, 2)) : '' @endphp</b></td>
                <td width='20mm' align="right"><b>@php echo $scol10 > 0 ? trim(number_format($scol10, 2)) : '' @endphp</b></td>
                @php
                    $scol1 = 0;
                    $scol2 = 0;
                    $scol3 = 0;
                    $scol4 = 0;
                    $scol5 = 0;
                    $scol6 = 0;
                    $scol7 = 0;
                    $scol9a = 0;
                    $scoldisc = 0;
                    $scol8 = 0;
                    $scol9 = 0;
                    $scol10 = 0;
                @endphp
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
            MI
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            TOTAL
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            DISC
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            PCF / VAT
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            GPR
        </th>
        <th width='20mm' style="text-align:center" bgcolor='#C0C0C0'>
            GROSS PROFIT
        </th>
    </tr>


</table>
{{-- </div> --}}

<table cellspacing='0' cellpadding='0.75'
    style='font-size:11px;  top:15mm; left:0mm; position:relative; width:100%; height:8mm; '>
    @endif
    @endforeach

    {{-- Total --}}
    <tr>
        <td width='100%' colspan="13">
            <hr
                style=" position: relative;
                        border: none;
                        height: 3px;
                        background: black;" />
        </td>
    </tr>
    <tr style="page-break-after: never;">
        <td width='20mm' align="right"><b>TOTAL:</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol1 > 0 ? trim(number_format($tcol1, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol2 > 0 ? trim(number_format($tcol2, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol3 > 0 ? trim(number_format($tcol3, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol4 > 0 ? trim(number_format($tcol4, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol5 > 0 ? trim(number_format($tcol5, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol6 > 0 ? trim(number_format($tcol6, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol7 > 0 ? trim(number_format($tcol7, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol9a > 0 ? trim(number_format($tcol9a, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcoldisc > 0 ? trim(number_format($tcoldisc, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol8 > 0 ? trim(number_format($tcol8, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol9 > 0 ? trim(number_format($tcol9, 2)) : '' @endphp</b></td>
        <td width='20mm' align="right"><b>@php echo $tcol10 > 0 ? trim(number_format($tcol10, 2)) : '' @endphp</b></td>
    </tr>

    {{-- END GROSS PROFIT COMPUTATION - LOT --}}

</table>
