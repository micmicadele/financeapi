@if ($child_key == 'orsource' && count($child_val['data']) > 0)
    @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.orsource-main-header', [
        'header'    => $header,
        'or_brcode' => $child['source_code'],
        'or_brname' => $child['source_name'],
    ])

    <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; color:#222;">
        @foreach ($child_val['data'] as $val)
            @php
                $orsource_row_counter += $val['row_count'];
            @endphp

            @if ($orsource_row_counter > 32 && $orsource_row_counter != 32)
                @include(
                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.orsource-page-cut',
                    [
                        'header'    => $header,
                        'or_brcode' => $child['source_code'],
                        'or_brname' => $child['source_name'],
                    ]
                )

                @php
                    $orsource_row_counter = $val['row_count'];
                @endphp
            @endif

            @foreach ($val['payment_lines'] as $i => $line)
                <tr style="border-bottom: 1px dotted black">
                    @if ($loop->first)
                        <td width=60 align='center' rowspan="{{ $val['row_count'] }}">{{ $val['ordate'] }}</td>
                        <td width=60 align='center' rowspan="{{ $val['row_count'] }}">{{ $val['ornum'] }}</td>
                        <td width=70 align='center' rowspan="{{ $val['row_count'] }}">{{ $val['contnum'] }}</td>
                        <td width=160 align='center' rowspan="{{ $val['row_count'] }}">{{ $val['payee'] }}</td>
                    @endif
                    <td width=70>{{ $line ? $line['type'] : '' }}</td>
                    <td width=70 align='right'>{{ $line ? $line['principal'] : '' }}</td>
                    <td width=70 align='right'>{{ $line ? $line['interest'] : '' }}</td>
                    <td width=10>&nbsp;</td>
                    <td width=80>{{ isset($val['sundry_lines'][$i]) && $val['sundry_lines'][$i] ? $val['sundry_lines'][$i]['code'] : '' }}</td>
                    <td width=70 align='right'>{{ isset($val['sundry_lines'][$i]) && $val['sundry_lines'][$i] ? $val['sundry_lines'][$i]['debit'] : '' }}</td>
                    <td width=70 align='right'>{{ isset($val['sundry_lines'][$i]) && $val['sundry_lines'][$i] ? $val['sundry_lines'][$i]['credit'] : '' }}</td>
                    @if ($loop->first)
                        <td width=70 align='right' rowspan="{{ $val['row_count'] }}">{{ $val['evat'] }}</td>
                    @endif
                </tr>
            @endforeach

            @if ($orsource_row_counter > 32)
                @include(
                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.orsource-page-cut',
                    [
                        'header'    => $header,
                        'or_brcode' => $child['source_code'],
                        'or_brname' => $child['source_name'],
                    ]
                )

                @php $orsource_row_counter = 0; @endphp
            @endif
        @endforeach

        <tr>
            <td colspan=12>&nbsp;</td>
        </tr>
        <tr>
            <td colspan=5>&nbsp;</td>
            <td colspan=7>
                <hr />
            </td>
        </tr>
        <tr>
            <td colspan=5 align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
            <td align='right'>
                <b>{{ $child_val['summary']['principal'] }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['interest'] }}</b>
            </td>
            <td colspan=2>&nbsp;</td>
            <td align='right'>
                <b>{{ $child_val['summary']['debit'] }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['credit'] }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['evat'] }}</b>
            </td>
        </tr>
    </table>

    {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

    @if (isset($child['accounts']['data']) && count($child['accounts']['data']) > 0)
        <div style="page-break-after: always; "></div>
    @endif
@endif
