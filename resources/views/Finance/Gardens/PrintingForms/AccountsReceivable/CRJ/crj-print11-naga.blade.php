<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CASH RECEIPTS JOURNAL</title>
    <style>
        @page {
            margin: 22mm 10mm 15mm 10mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        .page-header {
            position: fixed;
            top: -20mm;
            left: 0;
            right: 0;
            width: 100%;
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

        td {
            line-height: 1;
        }

        .page-number:before {
            content: "";
        }

        .section-break {
            page-break-before: always;
            break-before: page;
        }
    </style>
</head>

<body>
    <div class="page-header">
        <table style="font-size:11px; border-bottom: 1px solid black; width: 100%;">
            <tr>
                <td style="padding-bottom: 2px;">
                    <div style="font-weight:bold; text-transform:uppercase; font-size:14px;">
                        {{ $header['title'] ?? 'CASH RECEIPTS JOURNAL' }}
                    </div>
                    <div style="text-transform:uppercase; font-size:12px;">{{ $header['branch_details'] }}</div>
                    <div style="font-style:italic; font-size:11px;">
                        {{ $header['period_covered'] ?? ($header['covered_period'] ?? '') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <table class="page_footer" width="100%">
            <tr>
                <td style="text-align: left;">
                    <b>Run date: {{ now()->format('j-F Y h:i a') }}</b>
                </td>
                <td style="text-align: right;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </div>

    @foreach ($body as $source => $section)
        @php
            $or_brcode = $section['source_code'];
            $or_brname = $section['source_name'];
            $lots_gpc = $section['gpc']['lots'] ?? null;
            $plan_gpc = $section['gpc']['plan'] ?? null;
            $plus_gpc = $section['gpc']['plus'] ?? null;
            $disc_gpc = !empty($section['area_disc']['sections']) ? $section['area_disc'] : null;
            $lots_secs = array_values(array_filter($lots_gpc['sections'] ?? [], fn($s) => !empty($s['rows'])));
            $disc_secs = array_values(array_filter($disc_gpc['sections'] ?? [], fn($s) => !empty($s['rows'])));
            $lots_count = count($lots_secs);
            $disc_count = count($disc_secs);
        @endphp

        @if (!$loop->first)
            <div class="section-break"></div>
        @endif

        {{-- OR Source Section --}}
        @if (count($section['orsource']['data']) > 0)
            <table style="font-size:11px; width:100%; color:#222;">
                <thead>
                    <tr>
                        <td colspan="8" style="padding:2px 0;">
                            <b style="font-size:10px;">ORIGINAL LOTS</b>
                        </td>
                        <td colspan="4" style="padding:2px 0;" align="right">
                            <b style="font-size:10px;">OR SOURCE: {{ $or_brname }} [ {{ $or_brcode }} ]</b>
                        </td>
                    </tr>
                    @include('Finance.PrintingForms.CRJ.shared.col-orsource')
                </thead>
                <tbody>
                    @foreach ($section['orsource']['data'] as $receipt)
                        @foreach ($receipt['payment_lines'] as $i => $line)
                            <tr style="border-bottom: 1px dotted black">
                                <td width=60 align='center'>{{ $loop->first ? $receipt['ordate'] : '' }}</td>
                                <td width=60 align='center'>{{ $loop->first ? $receipt['ornum'] : '' }}</td>
                                <td width=70 align='center'>
                                    {{ $loop->first ? $receipt['contractnumber'] ?? '' : '' }}</td>
                                <td width=160 align='center'>{{ $loop->first ? $receipt['payee'] : '' }}</td>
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
                                <td width=70 align='right'>{{ $loop->first ? $receipt['evat'] : '' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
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
        @endif

        {{-- Book Entries --}}
        @if (isset($section['accounts']['data']) && count($section['accounts']['data']) > 0)
            <div class="section-break"></div>

            <table style="font-size:11px; width:100%; color:#222;">
                <thead>
                    <tr>
                        <td colspan="2" style="padding:2px 0;">
                            <b style="font-size:10px;">ORIGINAL LOTS</b>
                        </td>
                        <td colspan="2" style="padding:2px 0;" align="right">
                            <b style="font-size:10px;">OR SOURCE: {{ $or_brname }} [ {{ $or_brcode }} ]</b>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4" style="padding:2px 0;">
                            <b style="font-size:10px;">BOOK ENTRIES</b>
                        </td>
                    </tr>
                    @include('Finance.PrintingForms.CRJ.shared.col-accounts')
                </thead>
                <tbody>
                    @foreach ($section['accounts']['data'] as $account)
                        <tr>
                            <td width=90 align='left'>{{ $account['acctcode'] }}</td>
                            <td width=230 align='left'>{{ $account['acctname'] }}</td>
                            <td width=100 align='right'>{{ $account['pdr'] }}</td>
                            <td width=100 align='right'>{{ $account['pcr'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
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
        @endif

        {{-- GPC Sections --}}
        @if (!empty($section['gpc']))
            {{-- GPC-LOT: 14 cols (show_interest=true), all areas in one continuous table --}}
            @if ($lots_count > 0)
                <div class="section-break"></div>
                <table style="font-size:9px; width:100%; color:#222;">
                    <thead>
                        <tr>
                            <td colspan="9" style="padding:2px 0;">
                                <b style="font-size:10px;">ORIGINAL LOTS</b>
                            </td>
                            <td colspan="5" style="padding:2px 0;" align="right">
                                <b style="font-size:10px;">OR SOURCE: {{ $or_brname }} [ {{ $or_brcode }} ]</b>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="14" style="padding:2px 0;">
                                <b style="font-size:12px;">GROSS PROFIT COMPUTATION - LOT</b>
                            </td>
                        </tr>
                        @include('Finance.PrintingForms.CRJ.shared.col-gpc', [
                            'gpc_key' => 'lots',
                            'show_interest' => true,
                        ])
                    </thead>
                    <tbody>
                        @for ($ai = 0; $ai < $lots_count; $ai++)
                            @php $lot_sec = $lots_secs[$ai]; @endphp
                            <tr>
                                <td colspan="14" height="6" style="font-size:12px; padding-left:4px;">
                                    <b><i>{{ $lot_sec['label'] }}</i></b>
                                </td>
                            </tr>
                            @foreach ($lot_sec['rows'] as $gpcRow)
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
                                    <td width=62 align='right'>{{ $gpcRow['col_interest'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td colspan="14">&nbsp;</td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                                <td colspan="13">
                                    <hr />
                                </td>
                            </tr>
                            <tr>
                                <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col11'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col21'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col31'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col41'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col51'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col61'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col71'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col91'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['colx1'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col81'] ?? '-' }}</b></td>
                                <td align='right'>&nbsp;</td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col101'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $lot_sec['subtotal']['col_int1'] ?? '-' }}</b></td>
                            </tr>
                        @endfor
                        <tr>
                            <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol31'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol51'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol61'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol71'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol91'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcolx1'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol81'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol101'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $lots_gpc['grand_total']['gcol82'] ?? '-' }}</b></td>
                        </tr>
                    </tbody>
                </table>
            @endif

            {{-- GPC-PLAN: SUB-TOTAL + TOTAL --}}
            @if ($plan_gpc && !empty($plan_gpc['rows']))
                <div class="section-break"></div>
                <table style="font-size:9px; width:100%; color:#222;">
                    <thead>
                        <tr>
                            <td colspan="8" style="padding:2px 0;">
                                <b style="font-size:10px;">ORIGINAL LOTS</b>
                            </td>
                            <td colspan="4" style="padding:2px 0;" align="right">
                                <b style="font-size:10px;">OR SOURCE: {{ $or_brname }} [ {{ $or_brcode }} ]</b>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="12" style="padding:2px 0;">
                                <b style="font-size:12px;">GROSS PROFIT COMPUTATION - TRIVANTAGE</b>
                            </td>
                        </tr>
                        @include('Finance.PrintingForms.CRJ.shared.col-gpc', ['gpc_key' => 'plan'])
                    </thead>
                    <tbody>
                        @foreach ($plan_gpc['rows'] as $row)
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
                            <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col31'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col51'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col61'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col71'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col81'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col91'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $plan_gpc['subtotal']['col101'] ?? '-' }}</b></td>
                        </tr>
                        <tr>
                            <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol31'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol51'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol61'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol71'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol81'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol91'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $plan_gpc['grand_total']['gcol101'] ?? '-' }}</b></td>
                        </tr>
                    </tbody>
                </table>
            @endif

            {{-- GPC-PLUS: own page, always separate from LOT and from PLAN, SUB-TOTAL + TOTAL --}}
            @if ($plus_gpc && !empty($plus_gpc['rows']))
                <div class="section-break"></div>
                <table style="font-size:9px; width:100%; color:#222;">
                    <thead>
                        <tr>
                            <td colspan="8" style="padding:2px 0;">
                                <b style="font-size:10px;">ORIGINAL LOTS</b>
                            </td>
                            <td colspan="4" style="padding:2px 0;" align="right">
                                <b style="font-size:10px;">OR SOURCE: {{ $or_brname }} [ {{ $or_brcode }}
                                    ]</b>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="12" style="padding:2px 0;">
                                <b style="font-size:12px;">GROSS PROFIT COMPUTATION - TRIVANTAGE PLUS</b>
                            </td>
                        </tr>
                        @include('Finance.PrintingForms.CRJ.shared.col-gpc', ['gpc_key' => 'plus'])
                    </thead>
                    <tbody>
                        @foreach ($plus_gpc['rows'] as $row)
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
                            <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col31'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col51'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col61'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col71'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col81'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col91'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $plus_gpc['subtotal']['col101'] ?? '-' }}</b></td>
                        </tr>
                        <tr>
                            <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol31'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol51'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol61'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol71'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol81'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol91'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $plus_gpc['grand_total']['gcol101'] ?? '-' }}</b></td>
                        </tr>
                    </tbody>
                </table>
            @endif

            {{-- Combined PLAN+PLUS TOTAL (PLAN TOTAL row) --}}
            @if (!empty($section['gpc']['plan_plus_combined']))
                @php $ppc = $section['gpc']['plan_plus_combined']; @endphp
                <table style="font-size:9px; width:100%; color:#222;">
                    <tbody>
                        <tr>
                            <td>&nbsp;</td>
                            <td colspan="11">
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td align='right' style="font-size:9px;"><b>PLAN TOTAL</b></td>
                            <td align='right'><b>{{ $ppc['gcol11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol31'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol51'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol61'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol71'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol81'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $ppc['gcol91'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $ppc['gcol101'] ?? '-' }}</b></td>
                        </tr>
                    </tbody>
                </table>
            @endif

            {{-- GPR-DISCOUNTS: all areas in one continuous table --}}
            @if ($disc_count > 0)
                <div class="section-break"></div>
                <table style="font-size:9px; width:100%; color:#222;">
                    <thead>
                        <tr>
                            <td colspan="4" style="padding:2px 0;">
                                <b style="font-size:10px;">ORIGINAL LOTS</b>
                            </td>
                            <td colspan="3" style="padding:2px 0;" align="right">
                                <b style="font-size:10px;">OR SOURCE: {{ $or_brname }} [ {{ $or_brcode }}
                                    ]</b>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="7" style="padding:2px 0;">
                                <b style="font-size:12px;">GPR - DISCOUNTS</b>
                            </td>
                        </tr>
                        @include('Finance.PrintingForms.CRJ.shared.col-gpc', ['gpc_key' => 'disc'])
                    </thead>
                    <tbody>
                        @for ($ai = 0; $ai < $disc_count; $ai++)
                            @php $disc_sec = $disc_secs[$ai]; @endphp
                            <tr>
                                <td colspan="7" height="6" style="font-size:12px; padding-left:4px;">
                                    <b><i>{{ $disc_sec['label'] }}</i></b>
                                </td>
                            </tr>
                            @foreach ($disc_sec['rows'] as $gpcRow)
                                <tr>
                                    <td width=62 align='center'>{{ $gpcRow['contyear'] }}</td>
                                    <td width=62 align='right'>{{ $gpcRow['col1'] ?? '-' }}</td>
                                    <td width=62 align='right'>{{ $gpcRow['col2'] ?? '-' }}</td>
                                    <td width=62 align='right'>{{ $gpcRow['col3'] ?? '-' }}</td>
                                    <td width=62 align='right'>{{ $gpcRow['col4'] ?? '-' }}</td>
                                    <td width=62 align='right'>{{ $gpcRow['col5'] ?? '-' }}</td>
                                    <td width=62 align='right'>{{ $gpcRow['col6'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td colspan="7">&nbsp;</td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                                <td colspan="6">
                                    <hr />
                                </td>
                            </tr>
                            <tr>
                                <td align='right' style="font-size:9px;"><b>SUB-TOTAL</b>&nbsp;&nbsp;&nbsp;</td>
                                <td align='right'><b>{{ $disc_sec['subtotal']['col11'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $disc_sec['subtotal']['col21'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $disc_sec['subtotal']['col31'] ?? '-' }}</b></td>
                                <td align='right'>&nbsp;</td>
                                <td align='right'><b>{{ $disc_sec['subtotal']['col41'] ?? '-' }}</b></td>
                                <td align='right'><b>{{ $disc_sec['subtotal']['col51'] ?? '-' }}</b></td>
                            </tr>
                        @endfor
                        <tr>
                            <td align='right' style="font-size:9px;"><b>TOTAL</b></td>
                            <td align='right'><b>{{ $disc_gpc['grand_total']['gcol11'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $disc_gpc['grand_total']['gcol21'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $disc_gpc['grand_total']['gcol31'] ?? '-' }}</b></td>
                            <td align='right'>&nbsp;</td>
                            <td align='right'><b>{{ $disc_gpc['grand_total']['gcol41'] ?? '-' }}</b></td>
                            <td align='right'><b>{{ $disc_gpc['grand_total']['gcol51'] ?? '-' }}</b></td>
                        </tr>
                    </tbody>
                </table>
            @endif
        @endif

    @endforeach

    {{-- Journal Voucher Section (JV #1 and JV #3) --}}
    @if (count($jv_info) > 0)
        <div class="section-break"></div>

        @foreach ($jv_info as $jvno => $jv)
            @if (!empty($jv))
                <table style="font-size:11px; width:100%; color:#222;">
                    <thead>
                        <tr>
                            <td colspan="4" align='left'>
                                <b style='font-size:15px;'>JV # {{ $jvno }}</b>
                            </td>
                        </tr>
                        <tr>
                            <td width=90 align="center" height=12 style="border:1px solid black;">ACCOUNT CODE</td>
                            <td width=230 align="center" style="border:1px solid black;">ACCOUNT NAME</td>
                            <td width=100 align="center" style="border:1px solid black;">DEBIT</td>
                            <td width=100 align="center" style="border:1px solid black;">CREDIT</td>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jv as $val)
                            @if (empty($val['acctcode']))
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
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach
    @endif

    {{-- JV #1 Breakdown: UNREALIZED GROSS PROFIT per year (LOT + PLAN + PLAN PLUS) --}}
    @if (!empty($breakdown))
        <div class="section-break"></div>

        <table style="font-size:11px; width:100%; color:#222;">
            <thead>
                <tr>
                    <td colspan="4" style="padding:2px 0;">
                        <b style="font-size:12px;">JV # {{ $header['jvno'] }} UNREALIZED GROSS PROFIT - BREAKDOWN</b>
                    </td>
                </tr>
                <tr>
                    <td width=100 align="center" style="border:1px solid black;">YEAR</td>
                    <td width=120 align="center" style="border:1px solid black;">LOT</td>
                    <td width=120 align="center" style="border:1px solid black;">PLAN</td>
                    <td width=120 align="center" style="border:1px solid black;">PLAN PLUS</td>
                </tr>
            </thead>
            <tbody>
                @foreach ($breakdown as $brk)
                    @if ($brk['xcontyear'] === 'TOTAL')
                        <tr>
                            <td colspan=4>
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td width=100 align='center'><b>{{ $brk['xcontyear'] }}</b></td>
                            <td width=120 align='right'><b>{{ $brk['xonlot'] }}</b></td>
                            <td width=120 align='right'><b>{{ $brk['xonplan'] }}</b></td>
                            <td width=120 align='right'><b>{{ $brk['xonplanplus'] }}</b></td>
                        </tr>
                    @else
                        <tr>
                            <td width=100 align='center'>{{ $brk['xcontyear'] }}</td>
                            <td width=120 align='right'>{{ $brk['xonlot'] }}</td>
                            <td width=120 align='right'>{{ $brk['xonplan'] }}</td>
                            <td width=120 align='right'>{{ $brk['xonplanplus'] }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- JV #3 Breakdown: per-year LOT adjustment (PLAN always blank) --}}
    @if (!empty($breakdown_jv3))
        <div class="section-break"></div>

        <table style="font-size:11px; width:100%; color:#222;">
            <thead>
                <tr>
                    <td colspan="4" style="padding:2px 0;">
                        <b style="font-size:12px;">JV # {{ $header['jvno_3'] }} UNREALIZED GROSS PROFIT -
                            BREAKDOWN</b>
                    </td>
                </tr>
                <tr>
                    <td width=100 align="center" style="border:1px solid black;">YEAR</td>
                    <td width=120 align="center" style="border:1px solid black;">LOT</td>
                    <td width=120 align="center" style="border:1px solid black;">PLAN</td>
                    <td width=120 align="center" style="border:1px solid black;">PLAN PLUS</td>
                </tr>
            </thead>
            <tbody>
                @foreach ($breakdown_jv3 as $brk)
                    @if ($brk['xcontyear'] === 'TOTAL')
                        <tr>
                            <td colspan=4>
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td width=100 align='center'><b>{{ $brk['xcontyear'] }}</b></td>
                            <td width=120 align='right'><b>{{ $brk['xonlot'] }}</b></td>
                            <td width=120 align='right'><b>{{ $brk['xonplan'] }}</b></td>
                            <td width=120 align='right'><b>{{ $brk['xonplanplus'] }}</b></td>
                        </tr>
                    @else
                        <tr>
                            <td width=100 align='center'>{{ $brk['xcontyear'] }}</td>
                            <td width=120 align='right'>{{ $brk['xonlot'] }}</td>
                            <td width=120 align='right'>{{ $brk['xonplan'] }}</td>
                            <td width=120 align='right'>{{ $brk['xonplanplus'] }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @endif

    @include('Finance.PrintingForms.CRJ.partials.page-number')
</body>

</html>
