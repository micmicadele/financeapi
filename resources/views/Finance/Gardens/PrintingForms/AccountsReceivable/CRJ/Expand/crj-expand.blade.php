<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CASH RECEIPTS JOURNAL</title>
    <style>
        @page {
            margin: 10mm 10mm 15mm 10mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -8mm;
            width: 100%;
        }

        .page_footer {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }

        .page_footer td {
            border-top: 1px solid #A7A7A7;
            padding-top: 3px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .content {
            width: 100%;
        }

        .data-table {
            margin-top: 26mm;
        }

        .data-table-gpc {
            margin-top: 25mm;
        }
    </style>
</head>

<body>
    <div class="footer">
        <table class="page_footer" width="100%">
            <tr>
                <td style="text-align: left;">
                    <b>Finance v2 | Run Date: {{ now()->format('j-F Y h:i a') }} | CASH RECEIPTS JOURNAL |
                        {{ $header['start_period'] }} - {{ $header['end_period'] }} </b>
                </td>
                <td style="text-align: right;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </div>


    @foreach ($body as $branch => $section)
        @php
            $orsource_row_counter = $account_row_counter = $gpc_row_counter = 0;
        @endphp

        {{-- OR Source Section --}}
        @if (count($section['orsource']['data']) > 0)
            @include(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.orsource-main-header',
                ['header' => $header, 'branch' => $branch]
            )

            <table class="data-table">
                @foreach ($section['orsource']['data'] as $receipt)
                    @php $orsource_row_counter += count($receipt['acctcode']); @endphp

                    @if ($orsource_row_counter > 32)
                        @include(
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.orsource-page-cut',
                            ['header' => $header, 'branch' => $branch]
                        )
                        @php $orsource_row_counter = count($receipt['acctcode']); @endphp
                    @endif

                    <tr>
                        <td width=60 align='center'>{{ $receipt['ordate'] }}</td>
                        <td width=60 align='center'>{{ $receipt['ornum'] }}</td>
                        <td width=70 align='center'>{{ $receipt['contnum'] ?? '' }}</td>
                        <td width=160 align='center'>{{ $receipt['payee'] }}</td>
                        <td width=70>
                            @foreach ($receipt['paytype'] as $paytype)
                                {{ $paytype }} <br />
                            @endforeach
                        </td>
                        <td width=70 align='right'>
                            @foreach ($receipt['principal'] as $amount)
                                {{ !empty($amount) ? number_format((float) $amount, 2) : '-' }} <br />
                            @endforeach
                        </td>
                        <td width=70 align='right'>
                            @foreach ($receipt['interest'] as $amount)
                                {{ !empty($amount) ? number_format((float) $amount, 2) : '-' }} <br />
                            @endforeach
                        </td>
                        <td width=10>&nbsp;</td>
                        <td width=80>
                            @foreach ($receipt['acctcode'] as $acctcode)
                                {{ $acctcode }} <br />
                            @endforeach
                        </td>
                        <td width=70 align='right'>
                            @foreach ($receipt['debit'] as $amount)
                                {{ !empty($amount) ? number_format((float) $amount, 2) : '-' }}<br />
                            @endforeach
                        </td>
                        <td width=70 align='right'>
                            @foreach ($receipt['credit'] as $amount)
                                {{ !empty($amount) ? number_format((float) $amount, 2) : '-' }}<br />
                            @endforeach
                        </td>
                        <td width=70 align='right'>
                            {{ !empty($receipt['evat']) ? number_format((float) $receipt['evat'], 2) : '-' }}
                        </td>
                    </tr>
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
                        <b>{{ $section['orsource']['summary']['principal'] != 0 ? number_format($section['orsource']['summary']['principal'], 2) : '-' }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $section['orsource']['summary']['interest'] != 0 ? number_format($section['orsource']['summary']['interest'], 2) : '-' }}</b>
                    </td>
                    <td colspan=2>&nbsp;</td>
                    <td align='right'>
                        <b>{{ $section['orsource']['summary']['debit'] != 0 ? number_format($section['orsource']['summary']['debit'], 2) : '-' }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $section['orsource']['summary']['credit'] != 0 ? number_format($section['orsource']['summary']['credit'], 2) : '-' }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $section['orsource']['summary']['evat'] != 0 ? number_format($section['orsource']['summary']['evat'], 2) : '-' }}</b>
                    </td>
                </tr>
            </table>

            {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

            @if (count($section['accounts']['data']) > 0)
                <div style="page-break-after: always;"></div>
            @endif
        @endif

        {{-- Accounts Section --}}
        @if (isset($section['accounts']['data']) && count($section['accounts']['data']) > 0)
            @include(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-header',
                ['header' => $header, 'branch' => $branch]
            )

            @php $total_accounts = count($section['accounts']['data']); @endphp

            <table class="data-table">
                @foreach ($section['accounts']['data'] as $account)
                    @php $account_row_counter++; @endphp

                    @if ($account_row_counter > 27 && $total_accounts !== 27)
                        @include(
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
                            ['header' => $header, 'branch' => $branch]
                        )
                        @php $account_row_counter = 1; @endphp
                    @endif

                    <tr>
                        <td width=90 align='left'>{{ $account['acctcode'] }}</td>
                        <td width=230 align='left'>{{ $account['acctname'] }}</td>
                        <td width=100 align='right'>
                            {{ $account['pdr'] != 0 ? number_format($account['pdr'], 2) : '-' }}
                        </td>
                        <td width=100 align='right'>
                            {{ $account['pcr'] != 0 ? number_format($account['pcr'], 2) : '-' }}
                        </td>
                    </tr>

                    @if ($account_row_counter > 32)
                        @include(
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
                            ['header' => $header, 'branch' => $branch]
                        )
                        @php $account_row_counter = 0; @endphp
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
                        <b>{{ $section['accounts']['summary']['debit'] != 0 ? number_format($section['accounts']['summary']['debit'], 2) : '-' }}</b>
                    </td>
                    <td align='right'>
                        <b>{{ $section['accounts']['summary']['credit'] != 0 ? number_format($section['accounts']['summary']['credit'], 2) : '-' }}</b>
                    </td>
                </tr>
            </table>

            {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

            @if (count($section['gpc']) > 0)
                <div style="page-break-after: always;"></div>
            @endif
        @endif

        {{-- GPC Section --}}
        @if (count($section['gpc']) > 0 && count($section['gpc']['lots']) > 0)
            @foreach ($section['gpc'] as $gpc_type)
                @if (count($gpc_type) > 0)
                    @include(
                        'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.gpc-header',
                        ['header' => $header, 'branch' => $branch]
                    )

                    <table class="data-table-gpc">
                        @php
                            $grandTotals = array_fill_keys(
                                ['col2', 'col3', 'col4', 'col5', 'col6', 'col7', 'col9', 'coldisc', 'col8'],
                                0,
                            );
                        @endphp

                        @foreach ($gpc_type as $area => $areaData)
                            @if ($area !== 'summary' && !empty($areaData['data']) && count($areaData['data']) > 0)
                                @php
                                    $areaTotals = array_fill_keys(
                                        [
                                            'col1',
                                            'col2',
                                            'col3',
                                            'col4',
                                            'col5',
                                            'col6',
                                            'col7',
                                            'col9',
                                            'coldisc',
                                            'col8',
                                            'col10',
                                        ],
                                        0,
                                    );
                                @endphp

                                <tr>
                                    <td colspan="13" height="6" style="font-size: 12px; padding-left:4px;">
                                        <b><i>{{ $area }}</i></b>
                                    </td>
                                </tr>

                                @foreach ($areaData['data'] as $gpcRow)
                                    @php
                                        foreach (array_keys($areaTotals) as $col) {
                                            $areaTotals[$col] += $gpcRow[$col] ?? 0;
                                        }
                                        foreach (array_keys($grandTotals) as $col) {
                                            $grandTotals[$col] += $gpcRow[$col] ?? 0;
                                        }
                                        $gpc_row_counter++;
                                    @endphp

                                    @if ($gpc_row_counter > 25)
                                        @include(
                                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
                                            ['header' => $header, 'branch' => $branch]
                                        )
                                        @php $gpc_row_counter = 1; @endphp
                                    @endif

                                    <tr>
                                        <td width=40 align='center'>{{ $gpcRow['contyear'] }}</td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col1'] != 0 ? number_format($gpcRow['col1'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col2'] != 0 ? number_format($gpcRow['col2'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col3'] != 0 ? number_format($gpcRow['col3'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col4'] != 0 ? number_format($gpcRow['col4'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col5'] != 0 ? number_format($gpcRow['col5'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col6'] != 0 ? number_format($gpcRow['col6'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col7'] != 0 ? number_format($gpcRow['col7'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col9a'] != 0 ? number_format($gpcRow['col9a'], 2) : '-' }}
                                        </td>
                                        <td width=40 align='right'>
                                            {{ $gpcRow['coldisc'] != 0 ? number_format($gpcRow['coldisc'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col8'] != 0 ? number_format($gpcRow['col8'], 2) : '-' }}
                                        </td>
                                        <td width=40 align='right'>
                                            {{ $gpcRow['col9'] != 0 ? number_format($gpcRow['col9'], 2) : '-' }}
                                        </td>
                                        <td width=62 align='right'>
                                            {{ $gpcRow['col10'] != 0 ? number_format($gpcRow['col10'], 2) : '-' }}
                                        </td>
                                    </tr>

                                    @if ($gpc_row_counter > 32)
                                        @include(
                                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.accounts-page-cut',
                                            ['header' => $header, 'branch' => $branch]
                                        )
                                        @php $gpc_row_counter = 0; @endphp
                                    @endif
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
                                    <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b>&nbsp;&nbsp;&nbsp;
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col1'] != 0 ? number_format($areaTotals['col1'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col2'] != 0 ? number_format($areaTotals['col2'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col3'] != 0 ? number_format($areaTotals['col3'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col4'] != 0 ? number_format($areaTotals['col4'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col5'] != 0 ? number_format($areaTotals['col5'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col6'] != 0 ? number_format($areaTotals['col6'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col7'] != 0 ? number_format($areaTotals['col7'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col9'] != 0 ? number_format($areaTotals['col9'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['coldisc'] != 0 ? number_format($areaTotals['coldisc'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col8'] != 0 ? number_format($areaTotals['col8'], 2) : '-' }}</b>
                                    </td>
                                    <td align='right'>&nbsp;</td>
                                    <td align='right'>
                                        <b>{{ $areaTotals['col10'] != 0 ? number_format($areaTotals['col10'], 2) : '-' }}</b>
                                    </td>
                                </tr>
                            @endif
                        @endforeach

                        <tr>
                            <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'>
                                <b>{{ $grandTotals['col2'] != 0 ? number_format($grandTotals['col2'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col3'] != 0 ? number_format($grandTotals['col3'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col4'] != 0 ? number_format($grandTotals['col4'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col5'] != 0 ? number_format($grandTotals['col5'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col6'] != 0 ? number_format($grandTotals['col6'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col7'] != 0 ? number_format($grandTotals['col7'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col9'] != 0 ? number_format($grandTotals['col9'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['coldisc'] != 0 ? number_format($grandTotals['coldisc'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>
                                <b>{{ $grandTotals['col8'] != 0 ? number_format($grandTotals['col8'], 2) : '-' }}</b>
                            </td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'>&nbsp;</td>
                        </tr>
                    </table>

                    {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

                    <div style="page-break-after: always;"></div>
                @endif
            @endforeach
        @endif
    @endforeach

    {{-- Journal Voucher Section --}}
    @if (count($jv_info) > 0)
        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.components.jv-header', [
            'header' => $header,
        ])

        @foreach ($jv_info as $jvno => $jv)
            @if (!empty($jv))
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

                    @foreach ($jv['data'] as $entry)
                        <tr>
                            <td width=90 align="left">{{ $entry['acctcode'] }}</td>
                            <td width=230 align="center">{{ $entry['acctname'] }}</td>
                            <td width=100 align="right">
                                {{ $entry['debit'] != 0 ? number_format($entry['debit'], 2) : '-' }}
                            </td>
                            <td width=100 align="right">
                                {{ $entry['credit'] != 0 ? number_format($entry['credit'], 2) : '-' }}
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
            @endif
        @endforeach
    @endif

    {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

</body>

</html>
