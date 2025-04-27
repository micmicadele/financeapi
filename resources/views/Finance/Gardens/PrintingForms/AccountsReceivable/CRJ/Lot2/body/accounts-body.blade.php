@if ($child_key == 'accounts' && isset($child['accounts']['data']) && count($child['accounts']['data']) > 0)
    @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.accounts-header', [
        'header' => $header,
        'branch' => $parent,
    ])

    @php $total_account = count($child_val['data']); @endphp

    <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:20mm; color:#222;">
        @foreach ($child_val['data'] as $row => $val)
            @php $account_row_counter++; @endphp

            @if ($account_row_counter > 27 && $total_account != 27)
                @include(
                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.accounts-page-cut',
                    ['header' => $header, 'branch' => $parent]
                )
                @php
                    $account_row_counter = 0;
                    $account_row_counter++;
                @endphp
            @endif

            <tr>
                <td width=90 align='left'>{{ $val['acctcode'] }}</td>
                <td width=230 align='left'>{{ $val['acctname'] }}</td>
                <td width=100 align='right'>
                    {{ $val['pdr'] != 0 ? number_format($val['pdr'], 2) : '-' }}
                </td>
                <td width=100 align='right'>
                    {{ $val['pcr'] != 0 ? number_format($val['pcr'], 2) : '-' }}
                </td>
            </tr>

            @if ($account_row_counter > 32)
                @include(
                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.accounts-page-cut',
                    ['header' => $header, 'branch' => $parent]
                )
                @php $account_row_counter = 0;  @endphp
            @endif
        @endforeach

        <tr>
            <td colspan=4>&nbsp;</td>
        </tr>
        <tr>
            <td colspan=2>&nbsp;</td>
            <td colspan=2>
                <hr />
            </td>
        </tr>
        <tr>
            <td colspan=2 align='right'><b>TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
            <td align='right'>
                <b>{{ $child_val['summary']['debit'] != 0 ? number_format($child_val['summary']['debit'], 2) : '-' }}</b>
            </td>
            <td align='right'>
                <b>{{ $child_val['summary']['credit'] != 0 ? number_format($child_val['summary']['credit'], 2) : '-' }}</b>
            </td>
        </tr>
    </table>

    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

    @if (isset($child['gpc']) && count($child['gpc']) > 0)
        <div style="page-break-after: always; "></div>
    @endif
@endif
