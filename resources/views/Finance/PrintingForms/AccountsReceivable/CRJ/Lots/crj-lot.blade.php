<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPTS JOURNAL</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @foreach ($body as $parent => $child)
            @foreach ($child as $child_key => $child_val)
                @php
                    $row_color = 0;
                    $total_or = 0;
                    $orsource_row_counter = $account_row_counter = $gpc_row_counter = 0;
                @endphp

                @if ($child_key == 'orsource' && count($child_val['data']) > 0)
                    @include(
                        'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-main-header',
                        ['header' => $header, 'branch' => $parent]
                    )

                    <table border=1
                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:26mm; color:#222;">
                        @foreach ($child_val['data'] as $row => $val)
                            @php
                                $modulo = $row_color % 2;
                            @endphp

                            @php
                                $orsource_row_counter += count($val['acctcode']);
                            @endphp

                            @if ($orsource_row_counter > 32 && $orsource_row_counter != 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php
                                    $orsource_row_counter = 0;
                                    $orsource_row_counter += count($val['acctcode']);
                                @endphp
                            @endif

                            @if ($modulo == 0)
                                <tr style='background-color:#f0f0f0;'>
                                @else
                                <tr style='background-color:#fff;'>
                            @endif

                            <td width=60 align='center'>{{ $val['ordate'] }}</td>
                            <td width=60 align='center'>{{ $val['ornum'] }}</td>
                            <td width=70 align='center'>{{ $val['contnum'] }}</td>
                            <td width=160 align='center'>{{ $val['payee'] }}</td>
                            <td width=70>
                                @foreach ($val['paytype'] as $paytype)
                                    {{ $paytype }} <br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['principal'] as $principal)
                                    {{ $principal }} <br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['interest'] as $interest)
                                    {{ $interest }} <br />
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
                                    {{ $debit }}<br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                @foreach ($val['credit'] as $credit)
                                    {{ $credit }}<br />
                                @endforeach
                            </td>
                            <td width=70 align='right'>
                                {{ $val['evat'] }}
                            </td>
                            </tr>

                            @if ($orsource_row_counter > 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.orsource-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )

                                @php $orsource_row_counter = 0;  @endphp
                            @endif

                            @php $row_color++; @endphp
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
                                <b>{{ number_format($child_val['summary']['principal'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['interest'], 2) }}</b>
                            </td>
                            <td colspan=2>&nbsp;</td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['debit'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['credit'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['evat'], 2) }}</b>
                            </td>
                        </tr>
                    </table>

                    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

                    @if (count($child['accounts']['data']) > 0)
                        <div style="page-break-after: always; "></div>
                    @endif
                @endif

                @if ($child_key == 'accounts' && count($child['accounts']['data']) > 0)
                    @include(
                        'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-header',
                        ['header' => $header, 'branch' => $parent]
                    )

                    @php $total_account = count($child_val['data']); @endphp

                    <table border=1
                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:26mm; color:#222;">
                        @foreach ($child_val['data'] as $row => $val)
                            @php
                                $modulo = $row_color % 2;
                            @endphp

                            @php $account_row_counter++; @endphp

                            @if ($account_row_counter > 27 && $total_account != 27)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )
                                @php
                                    $account_row_counter = 0;
                                    $account_row_counter++;
                                @endphp
                            @endif

                            @if ($modulo == 0)
                                <tr style='background-color:#f0f0f0;'>
                                @else
                                <tr style='background-color:#fff;'>
                            @endif

                            <td width=90 align='left'>{{ $val['acctcode'] }}</td>
                            <td width=230 align='left'>{{ $val['acctname'] }}</td>
                            <td width=100 align='right'>{{ $val['pdr'] }}</td>
                            <td width=100 align='right'>
                                {{ $val['pcr'] }}
                            </td>
                            </tr>

                            @if ($account_row_counter > 32)
                                @include(
                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-page-cut',
                                    ['header' => $header, 'branch' => $parent]
                                )
                                @php $account_row_counter = 0;  @endphp
                            @endif

                            @php $row_color++; @endphp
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
                                <b>{{ number_format($child_val['summary']['debit'], 2) }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ number_format($child_val['summary']['credit'], 2) }}</b>
                            </td>
                        </tr>
                    </table>

                    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

                    @if (count($child['gpc']) > 0)
                        <div style="page-break-after: always; "></div>
                    @endif
                @endif

                @if ($child_key == 'gpc' && count($child['gpc']['lots']))
                    @php $counter = 0; @endphp
                    @foreach ($child_val as $gpc_type)
                        {{-- IF LOT, PLAN OR DISCOUNT IS SET --}}
                        @if (count($gpc_type) > 0)
                            @foreach ($gpc_type as $area => $val)
                                {{-- IF AREA DETAILS ARE SET --}}
                                @if ($counter < count($child_val))
                                    {{-- GPC HEADER --}}
                                    @include(
                                        'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.gpc-header',
                                        ['header' => $header, 'branch' => $parent, 'area_details' => $area]
                                    )

                                    {{-- GPC BODY --}}
                                    <table border=1
                                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
                                        @foreach ($val['data'] as $x)
                                            @php
                                                $modulo = $row_color % 2;
                                                $gpc_row_counter++;
                                            @endphp

                                            @if ($gpc_row_counter > 25 && $total_account != 25)
                                                @include(
                                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-page-cut',
                                                    ['header' => $header, 'branch' => $parent]
                                                )

                                                @php
                                                    $gpc_row_counter = 0;
                                                    $gpc_row_counter++;
                                                @endphp
                                            @endif

                                            @if ($modulo == 0)
                                                <tr style='background-color:#f0f0f0;'>
                                                @else
                                                <tr style='background-color:#fff;'>
                                            @endif

                                            <td width=40 align='center'>{{ $x['contyear'] }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col1'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col2'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col3'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col4'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col5'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col6'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col7'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col9a'], 2) }}</td>
                                            <td width=40 align='right'>{{ number_format($x['coldisc'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col8'], 2) }}</td>
                                            <td width=40 align='right'>{{ number_format($x['col9'], 2) }}</td>
                                            <td width=62 align='right'>{{ number_format($x['col10'], 2) }}</td>
                                            </tr>

                                            @if ($gpc_row_counter > 32)
                                                @include(
                                                    'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.accounts-page-cut',
                                                    ['header' => $header, 'branch' => $parent]
                                                )
                                                @php $gpc_row_counter = 0;  @endphp
                                            @endif

                                            @php $row_color++; @endphp
                                        @endforeach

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
                                            <td align='right'><b>SUB - TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col11'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col21'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col31'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col41'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col51'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col61'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col71'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col91'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['colx1'], 2) }}</b>
                                            </td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col81'], 2) }}</b>
                                            </td>
                                            <td align='right'>&nbsp;</td>
                                            <td align='right'>
                                                <b>{{ number_format($val['summary']['col101'], 2) }}</b>
                                            </td>
                                        </tr>


                                    </table>
                                @endif

                                @php $counter++; @endphp

                                @if ($counter == count($child_val))
                                    @include('Finance.components.page-footer', [
                                        'footer_details' => (array) $header,
                                    ])

                                    <div style="page-break-after: always; "></div>
                                @endif
                            @endforeach

                            {{-- <table border=1
                                style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:28mm; color:#222;">
                                <tr>
                                    <td align='right'><b>GRAND TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                                    <td align='right'>&nbsp;</td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol21'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol31'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol41'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol51'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol61'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol71'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol91'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcolx1'] }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $gpc_type['summary']['gcol81'] }}</b>
                                    </td>
                                    <td align='right'>&nbsp;</td>
                                    <td align='right'>&nbsp;</td>
                                </tr>
                            </table> --}}
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endforeach

        @if (count($jv_info) > 0)

            @include('Finance.PrintingForms.AccountsReceivable.CRJ.Lots.components.jv-header', [
                'header' => $header,
            ])

            @php $counter = 1 @endphp

            @foreach ($jv_info as $jvno => $jv)
                @php $jv_row_counter = 0; @endphp

                <table border=1
                    style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; color:#222;">

                    <tr>
                        <td colspan="4" align='left'><b style='font-size:15px;'>JV # {{ $jvno }}</b></td>
                    </tr>

                    <tr>
                        <td width=90 align="center">ACCOUNT CODE</td>
                        <td width=230 align="center">ACCOUNT TITLE</td>
                        <td width=100 align="center">DEBIT</td>
                        <td width=100 align="center">CREDIT</td>
                    </tr>

                    @foreach ($jv['data'] as $val)
                        @php
                            $modulo = $row_color % 2;
                            $jv_row_counter++;
                        @endphp

                        @if ($modulo == 0)
                            <tr style='background-color:#f0f0f0;'>
                            @else
                            <tr style='background-color:#fff;'>
                        @endif

                        <td width=90 align="left">{{ $val['acctcode'] }}</td>
                        <td width=230 align="center">{{ $val['acctname'] }}</td>
                        <td width=100 align="right">{{ number_format($val['debit'], 2) }}</td>
                        <td width=100 align="right">{{ number_format($val['credit'], 2) }}</td>
                        </tr>

                        @php $row_color++; @endphp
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
                            <b>{{ number_format($jv['summary']['debit'], 2) }}</b>
                        </td>
                        <td align='right'>
                            <b>{{ number_format($jv['summary']['credit'], 2) }}</b>
                        </td>
                    </tr>
                </table>


                @php $jv_row_counter++ @endphp
            @endforeach

        @endif

        @include('Finance.components.page-footer', ['footer_details' => (array) $header])

    </page>
</body>

</html>
