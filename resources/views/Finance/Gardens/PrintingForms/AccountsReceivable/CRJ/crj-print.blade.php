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
            font-size: 11px;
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

        .data-table {
            margin-top: 20mm;
        }

        .data-table-gpc {
            margin-top: 32mm;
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


    @foreach ($body as $source => $section)
        @php
            $orsource_row_counter = $account_row_counter = 0;
            $or_brcode = $section['source_code'];
            $or_brname = $section['source_name'];
        @endphp

        {{-- OR Source Section --}}
        @if (count($section['orsource']['data']) > 0)
            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.orsource-main-header', [
                'header' => $header,
                'or_brcode' => $or_brcode,
                'or_brname' => $or_brname,
            ])

            <table class="data-table">
                @foreach ($section['orsource']['data'] as $receipt)
                    @php $orsource_row_counter += $receipt['row_count']; @endphp

                    @if ($orsource_row_counter > 28)
                        @include(
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.orsource-page-cut',
                            ['header' => $header, 'or_brcode' => $or_brcode, 'or_brname' => $or_brname]
                        )
                        @php $orsource_row_counter = $receipt['row_count']; @endphp
                    @endif

                    @foreach ($receipt['payment_lines'] as $i => $line)
                        <tr style="border-bottom: 1px dotted black">
                            @if ($loop->first)
                                <td width=60 align='center' rowspan="{{ $receipt['row_count'] }}">
                                    {{ $receipt['ordate'] }}</td>
                                <td width=60 align='center' rowspan="{{ $receipt['row_count'] }}">
                                    {{ $receipt['ornum'] }}</td>
                                <td width=70 align='center' rowspan="{{ $receipt['row_count'] }}">
                                    {{ $receipt['contnum'] ?? '' }}</td>
                                <td width=160 align='center' rowspan="{{ $receipt['row_count'] }}">
                                    {{ $receipt['payee'] }}</td>
                            @endif
                            <td width=70>{{ $line ? $line['type'] : '' }}</td>
                            <td width=70 align='right'>{{ $line ? $line['principal'] : '' }}</td>
                            <td width=70 align='right'>{{ $line ? $line['interest'] : '' }}</td>
                            <td width=10>&nbsp;</td>
                            <td width=80>
                                {{ isset($receipt['sundry_lines'][$i]) && $receipt['sundry_lines'][$i] ? $receipt['sundry_lines'][$i]['code'] : '' }}
                            </td>
                            <td width=70 align='right'>
                                {{ isset($receipt['sundry_lines'][$i]) && $receipt['sundry_lines'][$i] ? $receipt['sundry_lines'][$i]['debit'] : '' }}
                            </td>
                            <td width=70 align='right'>
                                {{ isset($receipt['sundry_lines'][$i]) && $receipt['sundry_lines'][$i] ? $receipt['sundry_lines'][$i]['credit'] : '' }}
                            </td>
                            @if ($loop->first)
                                <td width=70 align='right' rowspan="{{ $receipt['row_count'] }}">
                                    {{ $receipt['evat'] }}</td>
                            @endif
                        </tr>
                    @endforeach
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
                    <td align='right'><b>{{ $section['orsource']['summary']['principal'] }}</b></td>
                    <td align='right'><b>{{ $section['orsource']['summary']['interest'] }}</b></td>
                    <td colspan=2>&nbsp;</td>
                    <td align='right'><b>{{ $section['orsource']['summary']['debit'] }}</b></td>
                    <td align='right'><b>{{ $section['orsource']['summary']['credit'] }}</b></td>
                    <td align='right'><b>{{ $section['orsource']['summary']['evat'] }}</b></td>
                </tr>
            </table>

            @if (count($section['accounts']['data']) > 0)
                <div style="page-break-after: always;"></div>
            @endif
        @endif

        {{-- Accounts Section --}}
        @if (isset($section['accounts']['data']) && count($section['accounts']['data']) > 0)
            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.accounts-header', [
                'header' => $header,
                'or_brcode' => $or_brcode,
                'or_brname' => $or_brname,
            ])

            @php $total_accounts = count($section['accounts']['data']); @endphp

            <table class="data-table">
                @foreach ($section['accounts']['data'] as $account)
                    @php $account_row_counter++; @endphp

                    @if ($account_row_counter > 27 && $total_accounts !== 27)
                        @include(
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.accounts-page-cut',
                            ['header' => $header, 'or_brcode' => $or_brcode, 'or_brname' => $or_brname]
                        )
                        @php $account_row_counter = 1; @endphp
                    @endif

                    <tr>
                        <td width=90 align='left'>{{ $account['acctcode'] }}</td>
                        <td width=230 align='left'>{{ $account['acctname'] }}</td>
                        <td width=100 align='right'>{{ $account['pdr'] }}</td>
                        <td width=100 align='right'>{{ $account['pcr'] }}</td>
                    </tr>

                    @if ($account_row_counter > 32)
                        @include(
                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.accounts-page-cut',
                            ['header' => $header, 'or_brcode' => $or_brcode, 'or_brname' => $or_brname]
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
                    <td align='right'><b>{{ $section['accounts']['summary']['debit'] }}</b></td>
                    <td align='right'><b>{{ $section['accounts']['summary']['credit'] }}</b></td>
                </tr>
            </table>

            @if (empty($section['gpc']['lots']['sections']))
                <div style="page-break-after: always;"></div>
            @endif
        @endif

        {{-- GPC Section --}}
        @if (!empty($section['gpc']))
            @foreach ($section['gpc'] as $gpc_key => $gpc_type)
                @if (!is_null($gpc_type))
                    @php
                        $is_sections_type = in_array($gpc_key, ['lots', 'disc']);
                        $gpc_has_data = $is_sections_type ? !empty($gpc_type['sections']) : !empty($gpc_type['rows']);
                        $gpc_row_counter = 0;
                    @endphp

                    @if ($gpc_has_data)
                        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-header', [
                            'header' => $header,
                            'or_brcode' => $or_brcode,
                            'or_brname' => $or_brname,
                            'gpc_key' => $gpc_key,
                        ])

                        <table class="data-table-gpc">

                            @if ($is_sections_type)
                                {{-- lots / disc: area sections --}}
                                @foreach ($gpc_type['sections'] as $section_gpc)
                                    @if (!empty($section_gpc['rows']))
                                        <tr>
                                            <td colspan="{{ $gpc_key === 'disc' ? 7 : 13 }}" height="6"
                                                style="font-size: 12px; padding-left:4px;">
                                                <b><i>{{ $section_gpc['label'] }}</i></b>
                                            </td>
                                        </tr>

                                        @foreach ($section_gpc['rows'] as $gpcRow)
                                            @php $gpc_row_counter++; @endphp

                                            @if ($gpc_row_counter > 25)
                                                @include(
                                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-page-cut',
                                                    [
                                                        'header' => $header,
                                                        'or_brcode' => $or_brcode,
                                                        'or_brname' => $or_brname,
                                                        'gpc_key' => $gpc_key,
                                                    ]
                                                )
                                                @php $gpc_row_counter = 1; @endphp
                                            @endif

                                            @if ($gpc_key === 'disc')
                                                <tr>
                                                    <td width=62 align='center'>{{ $gpcRow['contyear'] }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col1'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col2'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col3'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col4'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col5'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col6'] ?? '-' }}</td>
                                                </tr>
                                            @else
                                                <tr>
                                                    <td width=40 align='center'>{{ $gpcRow['contyear'] }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col1'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col2'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col3'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col4'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col5'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col6'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col7'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col9a'] ?? '-' }}</td>
                                                    <td width=40 align='right'>{{ $gpcRow['coldisc'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col8'] ?? '-' }}</td>
                                                    <td width=40 align='right'>{{ $gpcRow['col9'] ?? '-' }}</td>
                                                    <td width=62 align='right'>{{ $gpcRow['col10'] ?? '-' }}</td>
                                                </tr>
                                            @endif

                                            @if ($gpc_row_counter > 32)
                                                @include(
                                                    'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-page-cut',
                                                    [
                                                        'header' => $header,
                                                        'or_brcode' => $or_brcode,
                                                        'or_brname' => $or_brname,
                                                        'gpc_key' => $gpc_key,
                                                    ]
                                                )
                                                @php $gpc_row_counter = 0; @endphp
                                            @endif
                                        @endforeach

                                        <tr>
                                            <td colspan="{{ $gpc_key === 'disc' ? 7 : 13 }}">&nbsp;</td>
                                        </tr>
                                        <tr>
                                            <td>&nbsp;</td>
                                            <td colspan="{{ $gpc_key === 'disc' ? 6 : 12 }}">
                                                <hr />
                                            </td>
                                        </tr>

                                        @if ($gpc_key === 'disc')
                                            {{-- Disc: blank at GPR RATE position (5), shift col41/col51 right --}}
                                            <tr>
                                                <td align='right' style="font-size:9px;">
                                                    <b>SUB-TOTAL</b>&nbsp;&nbsp;&nbsp;
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col11'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col21'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col31'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>&nbsp;</td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col41'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col51'] ?? '-' }}</b>
                                                </td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td align='right' style="font-size:9px;">
                                                    <b>SUB-TOTAL</b>&nbsp;&nbsp;&nbsp;
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col11'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col21'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col31'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col41'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col51'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col61'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col71'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col91'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['colx1'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col81'] ?? '-' }}</b>
                                                </td>
                                                <td align='right'>&nbsp;</td>
                                                <td align='right'>
                                                    <b>{{ $section_gpc['subtotal']['col101'] ?? '-' }}</b>
                                                </td>
                                            </tr>
                                        @endif
                                    @endif
                                @endforeach

                                {{-- Grand total --}}
                                @if ($gpc_key === 'disc')
                                    {{-- Disc: blank at GPR RATE position (5), shift gcol41/gcol51 right --}}
                                    <tr>
                                        <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
                                        <td align='right'><b>{{ $gpc_type['grand_total']['gcol11'] ?? '-' }}</b></td>
                                        <td align='right'><b>{{ $gpc_type['grand_total']['gcol21'] ?? '-' }}</b></td>
                                        <td align='right'><b>{{ $gpc_type['grand_total']['gcol31'] ?? '-' }}</b></td>
                                        <td align='right'>&nbsp;</td>
                                        <td align='right'><b>{{ $gpc_type['grand_total']['gcol41'] ?? '-' }}</b></td>
                                        <td align='right'><b>{{ $gpc_type['grand_total']['gcol51'] ?? '-' }}</b></td>
                                    </tr>
                                @else
                                    <tr>
                                        <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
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
                                        <td align='right'>&nbsp;</td>
                                    </tr>
                                @endif
                            @else
                                {{-- plan / plus: flat year rows --}}
                                @foreach ($gpc_type['rows'] as $row)
                                    @php $gpc_row_counter++; @endphp

                                    @if ($gpc_row_counter > 25)
                                        @include(
                                            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.gpc-page-cut',
                                            [
                                                'header' => $header,
                                                'or_brcode' => $or_brcode,
                                                'or_brname' => $or_brname,
                                                'gpc_key' => $gpc_key,
                                            ]
                                        )
                                        @php $gpc_row_counter = 1; @endphp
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
                                    <td colspan="12">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td colspan=2>&nbsp;</td>
                                    <td colspan=10>
                                        <hr />
                                    </td>
                                </tr>
                                <tr>
                                    <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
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
                                    <td align='right' style="font-size:9px;"><b>GRAND TOTAL</b></td>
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

                        <div style="page-break-after: always;"></div>
                    @endif
                @endif
            @endforeach
        @endif

    @endforeach

    {{-- Journal Voucher Section --}}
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

                        @if ($jv_row_counter > 30 && count($jv_info[$jvno]) !== $counter)
                            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.jv-page-cut')
                            @php $jv_row_counter = 1; @endphp
                        @endif

                        @if (count($jv_info[$jvno]) == $counter)
                            <tr>
                                <td align='right' colspan="2"><b>{{ $val['acctname'] }}</b></td>
                                <td align='right'><b>{{ $val['debit'] }}</b></td>
                                <td align='right'><b>{{ $val['credit'] }}</b></td>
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
        @if (!empty($breakdown))
            <div style="page-break-after: always;"></div>

            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.shared.breakdown', [
                'breakdown' => $breakdown,
                'jvno' => $header['jvno'],
            ])
        @endif
    @endif

</body>

</html>
