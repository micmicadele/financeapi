@if ($child_key == 'orsource' && count($child_val['data']) > 0)
    @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.orsource-main-header', [
        'header' => $header,
        'branch' => $parent,
    ])

    <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:20mm; color:#222;">
        @foreach ($child_val['data'] as $row => $val)
            @php
                $orsource_row_counter += count($val['acctcode']);
            @endphp

            @if ($orsource_row_counter > 32 && $orsource_row_counter != 32)
                @include(
                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.orsource-page-cut',
                    ['header' => $header, 'branch' => $parent]
                )

                @php
                    $orsource_row_counter = 0;
                    $orsource_row_counter += count($val['acctcode']);
                @endphp
            @endif


            <tr style="border-bottom: 1px dotted black">
                <td width=60 align='center'>{{ $val['ordate'] }}</td>
                <td width=60 align='center'>{{ $val['ornum'] }}</td>
                <td width=70 align='center'>{{ $val['contnum'] }}</td>
                <td width=160 align='center'>{{ $val['payee'] }}</td>
                <td width=70>
                    @foreach ($val['paytype'] as $paytype)
                        {{ strtoupper($paytype) }} <br />
                    @endforeach
                </td>
                <td width=70 align='right'>
                    @foreach ($val['principal'] as $principal)
                        {{ !empty($principal) ? number_format($principal, 2) : '-' }} <br />
                    @endforeach
                </td>
                <td width=70 align='right'>
                    @foreach ($val['interest'] as $interest)
                        {{ !empty($interest) ? number_format($interest, 2) : '-' }} <br />
                    @endforeach
                </td>
                <td width=10>&nbsp;</td>
                <td width=80>
                    @foreach ($val['acctcode'] as $acctcode)
                        {{ $acctcode }} <br />
                    @endforeach
                </td>
                <td width=70 align='right'>
                    @foreach ($val['debit'] as $debit)
                        {{ !empty($debit) ? number_format($debit, 2) : '-' }}<br />
                    @endforeach
                </td>
                <td width=70 align='right'>
                    @foreach ($val['credit'] as $credit)
                        {{ !empty($credit) ? number_format($credit, 2) : '-' }}<br />
                    @endforeach
                </td>
                <td width=70 align='right'>
                    {{ !empty($val['evat']) ? number_format($val['evat'], 2) : '-' }}
                </td>
            </tr>

            @if ($orsource_row_counter > 32)
                @include(
                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.orsource-page-cut',
                    ['header' => $header, 'branch' => $parent]
                )

                @php $orsource_row_counter = 0;  @endphp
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
                <b>{{ $child_val['summary']['principal'] != 0 ? number_format($child_val['summary']['principal'], 2) : '-' }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['interest'] != 0 ? number_format($child_val['summary']['interest'], 2) : '-' }}</b>
            </td>
            <td colspan=2>&nbsp;</td>
            <td align='right'>
                <b>{{ $child_val['summary']['debit'] != 0 ? number_format($child_val['summary']['debit'], 2) : '-' }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['credit'] != 0 ? number_format($child_val['summary']['credit'], 2) : '-' }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['evat'] != 0 ? number_format($child_val['summary']['evat'], 2) : '-' }}</b>
            </td>
        </tr>
    </table>

    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

    @if (isset($child['accounts']['data']) && count($child['accounts']['data']) > 0)
        <div style="page-break-after: always; "></div>
    @endif
@endif
