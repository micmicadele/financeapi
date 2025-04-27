@if (count($jv_info) > 0)

    {{-- @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.jv-header', [
        'header' => $header,
    ]) --}}

    @php $counter = 1 @endphp

    @foreach ($jv_info as $jvno => $jv)
        @if (!empty($jv))
            @php $jv_row_counter = 0; @endphp

            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:10mm; color:#222;">

                <tr>
                    <td colspan="4" align='left'>
                        <b style='font-size:15px;'>JV # {{ $jvno }}</b>
                    </td>
                </tr>

                <tr>
                    <td width=90 align="center" height=12 style="border:1px solid black;">ACCOUNT CODE</td>
                    <td width=230 align="center" style="border:1px solid black;">ACCOUNT TITLE</td>
                    <td width=100 align="center" style="border:1px solid black;">DEBIT</td>
                    <td width=100 align="center" style="border:1px solid black;">CREDIT</td>
                </tr>

                @foreach ($jv['data'] as $val)
                    @php
                        $jv_row_counter++;
                    @endphp

                    <tr>
                        <td width=90 height=8 align="left">{{ $val['acctcode'] }}</td>
                        <td width=230 align="center">{{ $val['acctname'] }}</td>
                        <td width=100 align="right">
                            {{ $val['debit'] != 0 ? number_format($val['debit'], 2) : '-' }}
                        </td>
                        <td width=100 align="right">
                            {{ $val['credit'] != 0 ? number_format($val['credit'], 2) : '-' }}
                        </td>
                    </tr>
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
                        <b>{{ $jv['summary']['debit'] != 0 ? number_format($jv['summary']['debit'], 2) : '-' }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $jv['summary']['credit'] != 0 ? number_format($jv['summary']['credit'], 2) : '-' }}</b>
                    </td>
                </tr>
            </table>

            @php $jv_row_counter++ @endphp
        @endif
    @endforeach

@endif
