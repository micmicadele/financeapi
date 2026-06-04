@if ($child_key == 'gpc' && !empty($child_val))
    @foreach ($child_val as $gpc_key => $gpc_type)
        @if (!is_null($gpc_type))
            @php
                $is_sections_type = in_array($gpc_key, ['lots', 'disc']);
                $has_data = $is_sections_type
                    ? !empty($gpc_type['sections'])
                    : !empty($gpc_type['rows']);
            @endphp

            @if ($has_data)
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.gpc-header', [
                    'header'    => $header,
                    'or_brcode' => $child['source_code'],
                    'or_brname' => $child['source_name'],
                    'gpc_key'   => $gpc_key,
                ])

                <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; color:#222;">

                    @if ($is_sections_type)
                        {{-- lots / disc: area sections with per-year rows --}}
                        @foreach ($gpc_type['sections'] as $gpc_section)
                            @if (!empty($gpc_section['rows']))
                                <tr>
                                    <td colspan="{{ $gpc_key === 'disc' ? 7 : 13 }}" height="6"
                                        style="font-size: 10px; padding-left:4px;">
                                        <b><i>{{ $gpc_section['label'] }}</i></b>
                                    </td>
                                </tr>

                                @foreach ($gpc_section['rows'] as $x)
                                    @php $gpc_row_counter++; @endphp

                                    @if ($gpc_row_counter > 32)
                                        @include(
                                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.gpc-page-cut',
                                            [
                                                'header'    => $header,
                                                'or_brcode' => $child['source_code'],
                                                'or_brname' => $child['source_name'],
                                                'gpc_key'   => $gpc_key,
                                            ]
                                        )
                                        @php $gpc_row_counter = 0; @endphp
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
                                    <td style="border-top:1px solid black;"
                                        colspan="{{ $gpc_key === 'disc' ? 7 : 13 }}">&nbsp;</td>
                                </tr>

                                @if ($gpc_key === 'disc')
                                    {{-- Disc: col4 = GPR RATE (not summed) → blank at position 5, shift GROSS PROFIT + NET DISC AMT right --}}
                                    <tr>
                                        <td align='right' style="font-size:9px;"><b>SUB - TOTAL</b></td>
                                        <td align='right'><b>{{ $gpc_section['subtotal']['col11'] ?? '-' }}</b></td>
                                        <td align='right'><b>{{ $gpc_section['subtotal']['col21'] ?? '-' }}</b></td>
                                        <td align='right'><b>{{ $gpc_section['subtotal']['col31'] ?? '-' }}</b></td>
                                        <td align='right'>&nbsp;</td>
                                        <td align='right'><b>{{ $gpc_section['subtotal']['col41'] ?? '-' }}</b></td>
                                        <td align='right'><b>{{ $gpc_section['subtotal']['col51'] ?? '-' }}</b></td>
                                    </tr>
                                @else
                                    <tr>
                                        <td align='right' style="font-size:9px;"><b>SUB - TOTAL</b></td>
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
                            {{-- Disc: blank at GPR RATE position (5), shift gcol41/gcol51 right --}}
                            <tr>
                                <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
                                <td align='right'><b>{{ $gpc_type['grand_total']['gcol11'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $gpc_type['grand_total']['gcol21'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $gpc_type['grand_total']['gcol31'] ?? '-' }}</b></td>
                                <td align='right'>&nbsp;</td>
                                <td align='right'><b>{{ $gpc_type['grand_total']['gcol41'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $gpc_type['grand_total']['gcol51'] ?? '-' }}</b></td>
                            </tr>
                        @else
                            <tr>
                                <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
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
                        {{-- plan / plus: flat year rows, no area breakdown --}}
                        @foreach ($gpc_type['rows'] as $row)
                            @php $gpc_row_counter++; @endphp

                            @if ($gpc_row_counter > 32)
                                @include(
                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.gpc-page-cut',
                                    [
                                        'header'    => $header,
                                        'or_brcode' => $child['source_code'],
                                        'or_brname' => $child['source_name'],
                                        'gpc_key'   => $gpc_key,
                                    ]
                                )
                                @php $gpc_row_counter = 0; @endphp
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
                            <td style="border-top:1px solid black;" colspan="12">&nbsp;</td>
                        </tr>
                        <tr>
                            <td align='right' style="font-size:9px;"><b>SUB - TOTAL</b></td>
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
                            <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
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

                </table>

                {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

                <div style="page-break-after: always; "></div>
            @endif
        @endif
    @endforeach
@endif
