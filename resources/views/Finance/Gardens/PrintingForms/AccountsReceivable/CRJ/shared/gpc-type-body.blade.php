{{--
    Shared GPC table body — used by both LOT/components/gpc-body and EXPAND/crj-expand.
    Caller is responsible for: @include gpc-header, opening <table>, closing </table>,
    and page-break-after. This partial owns everything between those tags.

    Required parameters:
      $gpc_key       — 'lots' | 'disc' | 'plan' | 'plus'
      $gpc_type      — the data array for this type
      $header        — page header array (passed through to page-cut)
      $or_brcode     — OR source code (passed through to page-cut)
      $or_brname     — OR source name (passed through to page-cut)
      $page_cut_view — full Blade view path for the page-cut include
--}}
@php
    $is_sections_type = in_array($gpc_key, ['lots', 'disc']);
    $disc_cols        = $gpc_key === 'disc' ? 7 : 13;
    $gpc_row_counter  = 0;
@endphp

@if ($is_sections_type)
    {{-- lots / disc: grouped by area section, with per-year rows --}}
    @foreach ($gpc_type['sections'] as $gpc_section)
        @if (!empty($gpc_section['rows']))
            <tr>
                <td colspan="{{ $disc_cols }}" height="6" style="font-size:12px; padding-left:4px;">
                    <b><i>{{ $gpc_section['label'] }}</i></b>
                </td>
            </tr>

            @foreach ($gpc_section['rows'] as $x)
                @php $gpc_row_counter++; @endphp

                @if ($gpc_row_counter > 30)
                    @include($page_cut_view, [
                        'header'    => $header,
                        'or_brcode' => $or_brcode,
                        'or_brname' => $or_brname,
                        'gpc_key'   => $gpc_key,
                    ])
                    @php $gpc_row_counter = 1; @endphp
                @endif

                @if ($gpc_key === 'disc')
                    <tr>
                        <td width=62 align='center'>{{ $x['contyear'] }}</td>
                        <td width=62 align='right'>{{ $x['col1'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col2'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col3'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col4'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col5'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col6'] ?? '-' }}</td>
                    </tr>
                @else
                    <tr>
                        <td width=62 align='center'>{{ $x['contyear'] }}</td>
                        <td width=62 align='right'>{{ $x['col1'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col2'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col3'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col4'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col5'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col6'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col7'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col9a'] ?? '-' }}</td>
                        <td width=40 align='right'>{{ $x['coldisc'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col8'] ?? '-' }}</td>
                        <td width=40 align='right'>{{ $x['col9'] ?? '-' }}</td>
                        <td width=62 align='right'>{{ $x['col10'] ?? '-' }}</td>
                    </tr>
                @endif
            @endforeach

            <tr>
                <td colspan="{{ $disc_cols }}" style="border-top: 1px solid black;">&nbsp;</td>
            </tr>

            @if ($gpc_key === 'disc')
                {{-- GPR RATE column (col4) is a rate, not summed — blank at position 5 --}}
                <tr>
                    <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col11'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col21'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col31'] ?? '-' }}</b></td>
                    <td align='right'>&nbsp;</td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col41'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col51'] ?? '-' }}</b></td>
                </tr>
            @else
                {{-- GPR column (col9) is a rate, not summed — blank at position 12 --}}
                <tr>
                    <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col11'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col21'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col31'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col41'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col51'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col61'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col71'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col91'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['colx1'] ?? '-' }}</b></td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col81'] ?? '-' }}</b></td>
                    <td align='right'>&nbsp;</td>
                    <td align='right'><b>{{ $gpc_section['subtotal']['col101'] ?? '-' }}</b></td>
                </tr>
            @endif
        @endif
    @endforeach

    {{-- Grand total --}}
    @if ($gpc_key === 'disc')
        <tr>
            <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol11'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol21'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol31'] ?? '-' }}</b></td>
            <td align='right'>&nbsp;</td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol41'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol51'] ?? '-' }}</b></td>
        </tr>
    @else
        <tr>
            <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol11'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol21'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol31'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol41'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol51'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol61'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol71'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol91'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcolx1'] ?? '-' }}</b></td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol81'] ?? '-' }}</b></td>
            <td align='right'>&nbsp;</td>
            <td align='right'><b>{{ $gpc_type['grand_total']['gcol101'] ?? '-' }}</b></td>
        </tr>
    @endif

@else
    {{-- plan / plus: flat year rows (no area grouping) --}}
    @foreach ($gpc_type['rows'] as $row)
        @php $gpc_row_counter++; @endphp

        @if ($gpc_row_counter > 30)
            @include($page_cut_view, [
                'header'    => $header,
                'or_brcode' => $or_brcode,
                'or_brname' => $or_brname,
                'gpc_key'   => $gpc_key,
            ])
            @php $gpc_row_counter = 1; @endphp
        @endif

        <tr>
            <td width=40 align='center'>{{ $row['yr'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col1'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col2'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col3'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col4'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col5'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col6'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col7'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col7a'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col8'] ?? '-' }}</td>
            <td width=40 align='right'>{{ $row['col9'] ?? '-' }}</td>
            <td width=62 align='right'>{{ $row['col10'] ?? '-' }}</td>
        </tr>
    @endforeach

    <tr>
        <td colspan="12" style="border-top: 1px solid black;">&nbsp;</td>
    </tr>
    {{-- GPR column (col9) is a rate — blank at position 11 --}}
    <tr>
        <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col11'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col21'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col31'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col41'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col51'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col61'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col71'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col81'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col91'] ?? '-' }}</b></td>
        <td align='right'>&nbsp;</td>
        <td align='right'><b>{{ $gpc_type['subtotal']['col101'] ?? '-' }}</b></td>
    </tr>
    <tr>
        <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol11'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol21'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol31'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol41'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol51'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol61'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol71'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol81'] ?? '-' }}</b></td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol91'] ?? '-' }}</b></td>
        <td align='right'>&nbsp;</td>
        <td align='right'><b>{{ $gpc_type['grand_total']['gcol101'] ?? '-' }}</b></td>
    </tr>
@endif
