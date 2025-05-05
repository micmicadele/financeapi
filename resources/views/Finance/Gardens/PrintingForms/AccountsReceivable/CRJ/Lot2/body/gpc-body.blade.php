@if ($child_key == 'gpc' && count($child['gpc']['lots']))
    @php $counter = 1; @endphp

    @foreach ($child_val as $gpc_type)
        {{-- IF LOT, PLAN OR DISCOUNT IS SET --}}
        @if (count($gpc_type) > 0)
            {{-- GPC HEADER --}}
            {{-- @include(
                                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.gpc-header',
                                ['header' => $header, 'branch' => $parent]
                            ) --}}

            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;">
                @php
                    $gcolx1 = $gcol101 = $gcol81 = $gcol91 = $gcol71 = $gcol61 = $gcol51 = $gcol41 = $gcol31 = $gcol21 = $gcol11 = 0;
                @endphp

                @foreach ($gpc_type as $area => $val)
                    {{-- IF AREA DETAILS ARE SET --}}
                    @if ($counter < count($child_val) && $area != 'summary')
                        {{-- GPC BODY --}}
                        @if (!empty($val['data']) && count($val['data']) > 0)
                            @php
                                $colx1 = $col101 = $col81 = $col91 = $col71 = $col61 = $col51 = $col41 = $col31 = $col21 = $col11 = 0;
                            @endphp

                            <tr>
                                <td colspan="13" height="6" style="font-size: 12px; padding-left:4px;">
                                    <b><i>{{ $area }}</i></b>
                                </td>
                            </tr>

                            @foreach ($val['data'] as $x)
                                @php
                                    $col11 += $x['col1'];
                                    $col21 += $x['col2'];
                                    $col31 += $x['col3'];
                                    $col41 += $x['col4'];
                                    $col51 += $x['col5'];
                                    $col61 += $x['col6'];
                                    $col71 += $x['col7'];
                                    $col91 += $x['col9'];
                                    $colx1 += $x['coldisc'];
                                    $col81 += $x['col8'];
                                    $col101 += $x['col10'];

                                    $gcol11 += $x['col1'];
                                    $gcol21 += $x['col2'];
                                    $gcol31 += $x['col3'];
                                    $gcol41 += $x['col4'];
                                    $gcol51 += $x['col5'];
                                    $gcol61 += $x['col6'];
                                    $gcol71 += $x['col7'];
                                    $gcol91 += $x['col9'];
                                    $gcolx1 += $x['coldisc'];
                                    $gcol81 += $x['col8'];
                                    $gcol101 += $x['col10'];

                                    $gpc_row_counter++;
                                @endphp

                                @if ($gpc_row_counter > 25 && $total_account != 25)
                                    @include(
                                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.accounts-page-cut',
                                        ['header' => $header, 'branch' => $parent]
                                    )

                                    @php
                                        $gpc_row_counter = 0;
                                        $gpc_row_counter++;
                                    @endphp
                                @endif

                                <tr>
                                    <td width=40 align='center'>{{ $x['contyear'] }}</td>
                                    <td width=62 align='right'>
                                        {{ $x['col1'] != 0 ? number_format($x['col1'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col2'] != 0 ? number_format($x['col2'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col3'] != 0 ? number_format($x['col3'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col4'] != 0 ? number_format($x['col4'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col5'] != 0 ? number_format($x['col5'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col6'] != 0 ? number_format($x['col6'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col7'] != 0 ? number_format($x['col7'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col9a'] != 0 ? number_format($x['col9a'], 2) : '-' }}
                                    </td>
                                    <td width=40 align='right'>
                                        {{ $x['coldisc'] != 0 ? number_format($x['coldisc'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col8'] != 0 ? number_format($x['col8'], 2) : '-' }}
                                    </td>
                                    <td width=40 align='right'>
                                        {{ $x['col9'] != 0 ? number_format($x['col9'], 2) : '-' }}
                                    </td>
                                    <td width=62 align='right'>
                                        {{ $x['col10'] != 0 ? number_format($x['col10'], 2) : '-' }}
                                    </td>
                                </tr>

                                @if ($gpc_row_counter > 32)
                                    @include(
                                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.accounts-page-cut',
                                        ['header' => $header, 'branch' => $parent]
                                    )
                                    @php $gpc_row_counter = 0;  @endphp
                                @endif
                            @endforeach
                        @endif

                        <tr>
                            <td colspan=13>&nbsp;</td>
                        </tr>
                        <tr>
                            <td>&nbsp;</td>
                            <td colspan=12>
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td align='right' style="font-size:9px;"><b>SUB -
                                    TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                            <td align='right'>
                                <b>{{ $col11 != 0 ? number_format($col11, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col21 != 0 ? number_format($col21, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col31 != 0 ? number_format($col31, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col41 != 0 ? number_format($col41, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col51 != 0 ? number_format($col51, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col61 != 0 ? number_format($col61, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col71 != 0 ? number_format($col71, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col91 != 0 ? number_format($col91, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $colx1 != 0 ? number_format($colx1, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $col81 != 0 ? number_format($col81, 2) : '-' }}</b>
                            </td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'>
                                <b>{{ $col101 != 0 ? number_format($col101, 2) : '-' }}</b>
                            </td>
                        </tr>
                    @endif

                    @php $counter++; @endphp

                    @if ($counter == count($child_val))
                        <tr>
                            <td align='right' style="font-size:8px;"><b>GRAND TOTAL</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'>
                                <b>{{ $gcol21 != 0 ? number_format($gcol21, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol31 != 0 ? number_format($gcol31, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol41 != 0 ? number_format($gcol41, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol51 != 0 ? number_format($gcol51, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol61 != 0 ? number_format($gcol61, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol71 != 0 ? number_format($gcol71, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol91 != 0 ? number_format($gcol91, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcolx1 != 0 ? number_format($gcolx1, 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $gcol81 != 0 ? number_format($gcol81, 2) : '-' }}</b>
                            </td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'>&nbsp;</td>
                        </tr>
            </table>

            @include('Finance.components.page-footer', [
                'footer_details' => (array) $header,
            ])

            <div style="page-break-after: always; "></div>
        @endif
    @endforeach
@endif
