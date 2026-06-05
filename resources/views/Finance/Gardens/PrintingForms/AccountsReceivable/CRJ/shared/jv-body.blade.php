@if (count($jv_info) > 0)

    @foreach ($jv_info as $jvno => $jv)
        @if (!empty($jv))
            <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; color:#222;">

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

                @php
                    $counter = 1;
                    $jv_row_counter = 0;
                @endphp

                @foreach ($jv as $val)
                    @php $jv_row_counter++; @endphp

                    {{-- Page-cut: fire before this row renders, but never on the TOTAL row --}}
                    @if ($jv_row_counter > 30 && count($jv_info[$jvno]) !== $counter)
                        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.jv-page-cut')
                        @php $jv_row_counter = 1; @endphp
                    @endif

                    @if (count($jv_info[$jvno]) == $counter)
                        <tr>
                            <td align='right' colspan="2">
                                <b>{{ $val['acctname'] }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $val['debit'] }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $val['credit'] }}</b>
                            </td>
                        </tr>
                    @else
                        <tr style="border-bottom: 1px dotted black">
                            <td width=90 height=8 align="left">{{ $val['acctcode'] }}</td>
                            <td width=230 align="center">{{ $val['acctname'] }}</td>
                            <td width=100 align="right">{{ $val['debit'] }}</td>
                            <td width=100 align="right">{{ $val['credit'] }}</td>
                        </tr>
                    @endif

                    @php $counter++ @endphp
                @endforeach

            </table>
        @endif
    @endforeach

@endif
