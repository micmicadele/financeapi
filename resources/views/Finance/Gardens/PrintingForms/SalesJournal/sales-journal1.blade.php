<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ strtoupper($header['branch_details']->BrLoc) }} |
    {{ $header['title'] . strtoupper($header['period_covered']) }}
</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 20px 25px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
        }

        footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            height: 50px;
        }

        hr {
            border: none;
            height: 2px;
            background-color: black;
            margin: 0;
        }

        .page-number:before {
            content: "Page " counter(page);
        }

        .page-break {
            page-break-after: always;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        thead tr {
            height: 24px;
        }

        thead th {
            vertical-align: middle;
            line-height: 1.2;
        }

        tbody tr td {
            font-size: 11px;
        }

        tfoot {
            display: table-footer-group;
        }

        tfoot tr td {
            font-size: 11px;
        }

        tr,
        td,
        th {
            font-size: 11px;
            padding: 2px 3px;
            box-sizing: border-box;
        }

        td {
            overflow: hidden;
            white-space: nowrap;
        }

        th {
            vertical-align: middle;
        }


        .area-title {
            font-size: 12px;
            text-align: left;
            padding-top: 5px;
            padding-bottom: 5px;
        }

        .header-title {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 18px;
        }

        .header-branch {
            text-transform: uppercase;
            font-size: 11px;
        }

        .header-period {
            font-style: italic;
            font-size: 11px;
            margin-bottom: 8px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            word-wrap: break-word;
        }

        .col-date {
            width: 8%;
        }

        .col-contract {
            width: 12%;
        }

        .col-name {
            width: 22%;
        }

        .col-lots {
            width: 5%;
        }

        .col-remarks {
            width: 10%;
        }
    </style>

</head>

<body>
    @include('Finance.components.page-footer', ['footer_remarks' => ''])
    @php
        $row_count = 0;
        $previous_key = '';
        $previous_area = '';
        $is_first_page = true;
    @endphp
    @foreach ($body as $mother_key => $mother_array)

        @foreach ($mother_array as $child_key => $child_array)

            @php
                $total_group_lots = 0;
                $total_group_lot_price = 0;
                $total_group_doc_fee_price = 0;
                $total_group_pcf = 0;
                $total_group_sales = 0;
            @endphp

            <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
                @php
                    $total_lots = 0;
                    $total_lot_price = 0;
                    $total_doc_fee = 0;
                    $total_pcf = 0;
                    $total_sales = 0;
                @endphp

                <table style="width:100%; border-collapse:collapse; table-layout:fixed;">

                    {{-- ================= HEADER TITLE ================= --}}
                    <thead>
                        <tr>
                            <th colspan="9" style="text-align:left; border:none;">
                                <div class="header-title">{{ $header['title'] }}</div>
                                <div class="header-branch">{{ $header['branch_details']->BrLoc }}</div>
                                <div class="header-period">{{ $header['period_covered'] }}</div>
                            </th>
                        </tr>

                        {{-- ================= COLUMN HEADERS ================= --}}
                        @if ($mother_key == 'LOT')
                            <tr>
                                <th rowspan="2" class="col-date text-center" style="border:1px solid black;">Date</th>

                                <th rowspan="2" class="col-contract text-center" style="border:1px solid black;">Contract No.</th>

                                <th rowspan="2" class="col-name text-center" style="border:1px solid black;">Buyer's Name</th>

                                <th rowspan="2" class="col-lots text-center" style="border:1px solid black;"># of<br>Lots</th>

                                <th colspan="2" class="text-center" style="border:1px solid black; white-space:nowrap;">
                                    Contract Receivable
                                </th>

                                <th rowspan="2" class="col-pcf text-center" style="border:1px solid black;">PCF</th>

                                <th rowspan="2" class="col-sales text-center" style="border:1px solid black;">Sales</th>

                                <th rowspan="2" class="col-remarks text-center" style="border:1px solid black;">Remarks</th>
                            </tr>

                            <tr>

                                <th class="col-price text-center" style="border:1px solid black;">
                                    Lot Price
                                </th>

                                <th class="col-doc text-center" style="border:1px solid black;">
                                    Doc Fee
                                </th>

                            </tr>
                        @else

                            <tr>
                                <th>Date</th>
                                <th>Contract No.</th>
                                <th colspan="2">Buyer</th>
                                <th colspan="2">Contract Receivable</th>
                                <th colspan="2">Sales</th>
                                <th>Remarks</th>
                            </tr>

                        @endif
                        <tr>
                            <th colspan="9" style=" text-align: center; font-size: 14px; font-weight: bold; padding: 10px 0;">
                                <u>{{ $child_key }}</u>
                            </th>
                        </tr>
                        {{-- AREA HEADER --}}

                    </thead>

                    {{-- AREA HEADER --}}

                    <tbody>

                        @php
                            $total_group_lots = 0;
                            $total_group_lot_price = 0;
                            $total_group_doc_fee_price = 0;
                            $total_group_pcf = 0;
                            $total_group_sales = 0;
                        @endphp

                        {{-- ================= DATA ================= --}}
                        @foreach ($child_array as $br_name => $lot)

                            @foreach ($lot as $area_key => $lots)

                                @php
                                    $total_lots = 0;
                                    $total_lot_price = 0;
                                    $total_doc_fee = 0;
                                    $total_pcf = 0;
                                    $total_sales = 0;
                                @endphp

                                {{-- AREA HEADER --}}
                                @if ($mother_key != 'ACCOUNT')
                                    <tr>
                                        <th colspan="9" class="area-title">
                                            <b>AREA: {{ strtoupper($area_key) }}</b>
                                        </th>
                                    </tr>
                                @endif
                                @if ($mother_key == 'LOT')

                                    @foreach ($lots as $row)

                                        <tr>
                                            <td align="center">{{ $row->contract_date }}</td>

                                            <td align="center">
                                                {{ $row->contract_number }}
                                            </td>

                                            <td>{{ $row->buyer }}</td>

                                            <td align="center">
                                                {{ $row->no_of_lots ?: '-' }}
                                            </td>

                                            <td align="right">
                                                {{ $row->lot_price ? number_format($row->lot_price, 2) : '-' }}
                                            </td>

                                            <td align="right">
                                                {{ $row->doc_fee ? number_format($row->doc_fee, 2) : '-' }}
                                            </td>

                                            <td align="right">
                                                {{ $row->pcf ? number_format($row->pcf, 2) : '-' }}
                                            </td>

                                            <td align="right">
                                                {{ $row->sales ? number_format($row->sales, 2) : '-' }}
                                            </td>

                                            <td>{{ $row->remarks }}</td>
                                        </tr>

                                        @php
                                            $total_lots += (float) $row->no_of_lots;
                                            $total_lot_price += (float) $row->lot_price;
                                            $total_doc_fee += (float) $row->doc_fee;
                                            $total_pcf += (float) $row->pcf;
                                            $total_sales += (float) $row->sales;
                                        @endphp

                                    @endforeach

                                    {{-- ================= AREA SUBTOTAL ================= --}}
                                    <tr>

                                        <td colspan="3" class="text-right" style="padding-top:4px;">
                                            <b>SUBTOTAL</b>
                                        </td>

                                        <td class="text-center" style="border-top:1px solid black; padding-top:4px;">
                                            <b>{{ $total_lots }}</b>
                                        </td>

                                        <td class="text-right" style="border-top:1px solid black; padding-top:4px;">
                                            <b>{{ number_format($total_lot_price, 2) }}</b>
                                        </td>

                                        <td class="text-right" style="border-top:1px solid black; padding-top:4px;">
                                            <b>{{ number_format($total_doc_fee, 2) }}</b>
                                        </td>

                                        <td class="text-right" style="border-top:1px solid black; padding-top:4px;">
                                            <b>{{ number_format($total_pcf, 2) }}</b>
                                        </td>

                                        <td class="text-right" style="border-top:1px solid black; padding-top:4px;">
                                            <b>{{ number_format($total_sales, 2) }}</b>
                                        </td>

                                        <td style="border-top:1px solid black;"></td>

                                    </tr>

                                    @php
                                        $total_group_lots += $total_lots;
                                        $total_group_lot_price += $total_lot_price;
                                        $total_group_doc_fee_price += $total_doc_fee;
                                        $total_group_pcf += $total_pcf;
                                        $total_group_sales += $total_sales;
                                    @endphp

                                @endif

                            @endforeach

                        @endforeach

                    </tbody>
                    <tfoot>

                        <tr>

                            <td colspan="3" class="text-right" style="padding-top:4px;">

                                <b>TOTAL:</b>

                            </td>

                            <td class="text-center" style="border-top:1px solid black; padding-top:4px;">

                                <b>{{ $total_group_lots }}</b>

                            </td>

                            <td class="text-right" style="border-top:1px solid black; padding-top:4px;">

                                <b>{{ number_format($total_group_lot_price, 2) }}</b>

                            </td>

                            <td class="text-right" style="border-top:1px solid black; padding-top:4px;">

                                <b>{{ number_format($total_group_doc_fee_price, 2) }}</b>

                            </td>

                            <td class="text-right" style="border-top:1px solid black; padding-top:4px;">

                                <b>{{ number_format($total_group_pcf, 2) }}</b>

                            </td>

                            <td class="text-right" style="border-top:1px solid black; padding-top:4px;">

                                <b>{{ number_format($total_group_sales, 2) }}</b>

                            </td>

                            <td style="border-top:1px solid black;"></td>

                        </tr>

                    </tfoot>

                    </tbody>

                </table>
                <div class="page-break"></div>
        @endforeach
    @endforeach
        <table style="width:100%; border-collapse:collapse; table-layout:fixed;">

            <thead>
                <tr>
                    <th colspan="9" style="text-align:left; border:none;">
                        <div class="header-title">{{ $header['title'] }}</div>
                        <div class="header-branch">{{ $header['branch_details']->BrLoc }}</div>
                        <div class="header-period">{{ $header['period_covered'] }}</div>
                    </th>
                </tr>

                <tr>
                    <th colspan="1" style="text-align:center; border:1px solid black;">Account Code</th>
                    <th colspan="4" style="text-align:center; border:1px solid black;">Account Name</th>
                    <th colspan="2" style="text-align:center; border:1px solid black;">Debit</th>
                    <th colspan="2" style="text-align:center; border:1px solid black;">Credit</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($account as $entry_key => $entries)

                    {{-- GROUP HEADER --}}
                    <tr>
                        <td colspan="9" style="text-align:left; font-size: 12px;">
                            <u><b>{{ $entry_key }}</b></u>
                        </td>
                    </tr>

                    {{-- ENTRIES --}}
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp

                    @foreach ($entries as $row)

                        <tr>
                            <td colspan="1" style="text-align:left;">
                                {{ $row->account_code }}
                            </td>

                            <td colspan="4">
                                {{ $row->account_name }}
                            </td>

                            <td colspan="2" style="text-align:right;">
                                {{ $row->cdebit != 0 ? number_format($row->cdebit, 2) : '' }}
                            </td>

                            <td colspan="2" style="text-align:right;">
                                {{ $row->ccredit != 0 ? number_format($row->ccredit, 2) : '' }}
                            </td>
                        </tr>

                        @php
                            $totalDebit += $row->cdebit;
                            $totalCredit += $row->ccredit;
                        @endphp


                    @endforeach

                    {{-- SUBTOTAL PER GROUP --}}
                    <tr>
                        <td colspan="5" style="text-align:right; font-weight:bold;">
                        </td>
                        <td colspan="2" style="text-align:right; border-top:1px solid black;">
                            <b>{{ number_format($totalDebit, 2) }}</b>
                        </td>

                        <td colspan="2" style="text-align:right; border-top:1px solid black;">
                            <b>{{ number_format($totalCredit, 2) }}</b>
                        </td>
                    </tr>

                @endforeach

            </tbody>

        </table>
    </page>

</body>

</html>
