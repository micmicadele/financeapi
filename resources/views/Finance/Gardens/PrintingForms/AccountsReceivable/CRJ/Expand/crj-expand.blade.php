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
                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.orsource-main-header',
                        ['header' => $header, 'branch' => $parent]
                    )

                    <table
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
                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.orsource-page-cut',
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
                            <td width=70 align='center'>{{ $val['contnum'] ?? '' }}</td>
                            <td width=160 align='center'>{{ $val['payee'] }}</td>
                            <td width=70>
                                @foreach ($val['paytype'] as $paytype)
                                    {{ $paytype }} <br />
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
                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.orsource-page-cut',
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

                    @if (count($child['accounts']['data']) > 0)
                        <div style="page-break-after: always; "></div>
                    @endif
                @endif

                @if ($child_key == 'accounts' && count($child['accounts']['data']) > 0)
                    @include(
                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-header',
                        ['header' => $header, 'branch' => $parent]
                    )

                    @php $total_account = count($child_val['data']); @endphp

                    <table
                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:26mm; color:#222;">
                        @foreach ($child_val['data'] as $row => $val)
                            @php
                                $modulo = $row_color % 2;
                            @endphp

                            @php $account_row_counter++; @endphp

                            @if ($account_row_counter > 27 && $total_account != 27)
                                @include(
                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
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
                            <td width=100 align='right'>
                                {{ $val['pdr'] != 0 ? number_format($val['pdr'], 2) : '-' }}
                            </td>
                            <td width=100 align='right'>
                                {{ $val['pcr'] != 0 ? number_format($val['pcr'], 2) : '-' }}
                            </td>
                            </tr>

                            @if ($account_row_counter > 32)
                                @include(
                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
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
                                <b>{{ $child_val['summary']['debit'] != 0 ? number_format($child_val['summary']['debit'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $child_val['summary']['credit'] != 0 ? number_format($child_val['summary']['credit'], 2) : '-' }}</b>
                            </td>
                        </tr>
                    </table>

                    @include('Finance.components.page-footer', ['footer_details' => (array) $header])

                    @if (count($child['gpc']) > 0)
                        <div style="page-break-after: always; "></div>
                    @endif
                @endif

                @if ($child_key == 'gpc' && count($child['gpc']) && count($child['gpc']['lots']))
                    @php $counter = 1; @endphp
                    @foreach ($child_val as $gpc_type)
                        {{-- IF LOT, PLAN OR DISCOUNT IS SET --}}
                        @if (count($gpc_type) > 0)
                            {{-- GPC HEADER --}}
                            @include(
                                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.gpc-header',
                                ['header' => $header, 'branch' => $parent]
                            )

                            <table
                                style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;">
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
                                                <td colspan="13" height="6"
                                                    style="font-size: 12px; padding-left:4px; background-color:#f0f0f0;">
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
                                                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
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
                                                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
                                                        ['header' => $header, 'branch' => $parent]
                                                    )
                                                    @php $gpc_row_counter = 0;  @endphp
                                                @endif

                                                @php $row_color++; @endphp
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
                                            <td align='right'><b>SUB - TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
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
                                            <td align='right'><b>GRAND TOTAL</b></td>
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
            @endforeach
        @endif
        @endforeach
        @endforeach

        @if (count($jv_info) > 0)

            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.jv-header', [
                'header' => $header,
            ])

            @php $counter = 1 @endphp

            @foreach ($jv_info as $jvno => $jv)
                @if (!empty($jv))
                    @php $jv_row_counter = 0; @endphp

                    <table
                        style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; color:#222;">

                        <tr>
                            <td colspan="4" align='left'>
                                <b style='font-size:15px;'>JV # {{ $jvno }}</b>
                            </td>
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
                            <td width=100 align="right">
                                {{ $val['debit'] != 0 ? number_format($val['debit'], 2) : '-' }}
                            </td>
                            <td width=100 align="right">
                                {{ $val['credit'] != 0 ? number_format($val['credit'], 2) : '-' }}
                            </td>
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

        @include('Finance.components.page-footer', ['footer_details' => (array) $header])

    </page>
</body>

</html>
