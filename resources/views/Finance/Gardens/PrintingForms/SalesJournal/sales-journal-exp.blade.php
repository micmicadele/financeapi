<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <title>
        {{ strtoupper($header['branch_details']->BrLoc) }} |
        {{ $header['title'] . strtoupper($header['period_covered']) }}
    </title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 20px 25px 25px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
        }

        header {
            position: fixed;
            top: -20mm;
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

        footer {
            position: fixed;
            bottom: -45px;
            left: 0;
            right: 0;
            height: 50px;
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

        .area-title,
        .book-title {
            font-size: 12px;
            padding: 5px 0;
        }

        .book-title {
            text-align: right;
        }

        .area-title {
            text-align: left;
        }

        th,
        td {
            padding: 3px 5px;
            vertical-align: middle;
        }

        td {
            overflow: hidden;
            white-space: nowrap;
        }

        .text-nowrap {
            white-space: nowrap;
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

        .col_row td {
            font-size: 11px;
        }

        .col_sub_total td {
            font-size: 11px;
            font-weight: bold;
        }

        .amount-col {
            width: 11%;
            text-align: right;
            white-space: nowrap;
            font-size: 10px;
        }

        .buyer-col {
            width: 22%;
            white-space: normal;
            word-break: normal;
            overflow-wrap: break-word;
            line-height: 1.2;
        }

        .remarks-col {
            width: 12%;
        }
    </style>
</head>

<body>

    @include('Finance.components.page-footer', ['footer_remarks' => ''])

    @foreach ($body as $mother_key => $mother_array)

        @foreach ($mother_array as $child_key => $areas)

            @php
                $total_group_lots = 0;
                $total_group_lot_price = 0;
                $total_group_doc_fee_price = 0;
                $total_group_pcf = 0;
                $total_group_sales = 0;
            @endphp

            <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

                <table>

                    <thead>

                        <tr>
                            <th colspan="9" style="text-align:left; border:none;">

                                <div class="header-title">
                                    {{ $header['title'] }}
                                </div>

                                <div class="header-branch">
                                    {{ $header['branch_details']->BrLoc }}
                                </div>

                                <div class="header-period">
                                    {{ $header['period_covered'] }}
                                </div>

                            </th>
                        </tr>

                        @if ($mother_key == 'LOT')

                            <tr>

                                <th rowspan="2" class="text-center text-nowrap"
                                    style="border:1px solid black; font-size:11px; width:9%;">
                                    Date
                                </th>

                                <th rowspan="2" class="text-center text-nowrap"
                                    style="border:1px solid black; font-size:11px; width:11%;">
                                    Contract No.
                                </th>

                                <th rowspan="2" class="text-center" style="border:1px solid black; font-size:11px; width:22%;">
                                    Buyer's Name
                                </th>

                                <th rowspan="2" class="text-center text-nowrap"
                                    style="border:1px solid black; font-size:11px; width:7%;">
                                    # of<br>Lots
                                </th>

                                <th colspan="2" class="text-center text-nowrap" style="border:1px solid black; font-size:11px;">
                                    Contract Receivable
                                </th>

                                <th rowspan="2" class="text-center text-nowrap"
                                    style="border:1px solid black; font-size:11px; width:11%;">
                                    PCF
                                </th>

                                <th rowspan="2" class="text-center text-nowrap"
                                    style="border:1px solid black; font-size:11px; width:11%;">
                                    Sales
                                </th>

                                <th rowspan="2" class="text-center" style="border:1px solid black; font-size:11px; width:12%;">
                                    Remarks
                                </th>

                            </tr>

                            <tr>

                                <th class="text-center text-nowrap" style="border:1px solid black; font-size:11px; width:11%;">
                                    Lot Price
                                </th>

                                <th class="text-center text-nowrap" style="border:1px solid black; font-size:11px; width:11%;">
                                    Doc Fee
                                </th>

                            </tr>

                        @else

                            <tr>

                                <th width="20mm" style="text-align:center" bgcolor="#df2f2f2">
                                    Date
                                </th>

                                <th width="30mm" style="text-align:center" bgcolor="#df2f2f2">
                                    Contract No.
                                </th>

                                <th colspan="2" width="80mm" style="text-align:center" bgcolor="#df2f2f2">
                                    Buyer's Name
                                </th>

                                <th colspan="2" width="50mm" style="text-align:center" bgcolor="#df2f2f2">
                                    Contract Receivable
                                </th>

                                <th colspan="2" width="50mm" style="text-align:center" bgcolor="#df2f2f2">
                                    Sales
                                </th>

                                <th width="30mm" style="text-align:center" bgcolor="#df2f2f2">
                                    Remarks
                                </th>

                            </tr>

                        @endif

                    </thead>

                    <tr>
                        <td colspan="9" style="padding-bottom:10px; font-size:13px; letter-spacing:3px; text-align:center;">

                            <b>
                                <u>{{ strtoupper($child_key) }}</u>
                            </b>

                        </td>
                    </tr>

                    <tbody>

                        @foreach ($areas as $area_key => $brname)

                            @foreach ($brname as $brname => $lots)

                                @if ($mother_key != 'ACCOUNT')

                                    <tr>
                                        <th colspan="4" class="area-title"><b>AREA: {{ strtoupper($area_key) }}</b></th>
                                        <th colspan="5" class="book-title"><b>BOOK: {{ strtoupper($brname) }}</b></th>
                                    </tr>

                                @else

                                    <tr>
                                        <td align="left" style="font-size:12px;" colspan="9">

                                            <b>
                                                <span style="text-decoration: underline;">
                                                    {{ strtoupper($br_name) }}
                                                </span>
                                            </b>

                                        </td>
                                    </tr>

                                @endif

                                @php
                                    $total_lots = 0;
                                    $total_lot_price = 0;
                                    $total_doc_fee = 0;
                                    $total_pcf = 0;
                                    $total_sales = 0;
                                    $total_debit = 0;
                                    $total_credit = 0;
                                @endphp

                                @if ($mother_key == 'LOT')

                                    @foreach ($lots as $lot)

                                        <tr class="col_row">

                                            <td align="center">
                                                {{ $lot->contract_date }}
                                            </td>

                                            <td align="center">
                                                {{ $lot->contract_number }}
                                            </td>

                                            <td>
                                                {{ $lot->buyer }}
                                            </td>

                                            <td align="center">
                                                {{ $lot->no_of_lots > 0 ? $lot->no_of_lots : '-' }}
                                            </td>

                                            <td class="amount-col">
                                                {{ $lot->lot_price > 0 ? number_format($lot->lot_price, 2) : '-' }}
                                            </td>

                                            <td class="amount-col">
                                                {{ $lot->doc_fee > 0 ? number_format($lot->doc_fee, 2) : '-' }}
                                            </td>

                                            <td class="amount-col">
                                                {{ $lot->pcf > 0 ? number_format($lot->pcf, 2) : '-' }}
                                            </td>

                                            <td class="amount-col">
                                                {{ $lot->sales > 0 ? number_format($lot->sales, 2) : '-' }}
                                            </td>

                                            <td align="center" class="remarks-col">
                                                {{ $lot->remarks }}
                                            </td>

                                        </tr>

                                        @php
                                            $total_lots += $lot->no_of_lots > 0 ? $lot->no_of_lots : 0;
                                            $total_lot_price += $lot->lot_price > 0 ? $lot->lot_price : 0;
                                            $total_doc_fee += $lot->doc_fee > 0 ? $lot->doc_fee : 0;
                                            $total_pcf += $lot->pcf > 0 ? $lot->pcf : 0;
                                            $total_sales += $lot->sales > 0 ? $lot->sales : 0;
                                        @endphp

                                    @endforeach

                                    <tr class="col_sub_total">

                                        <td align="right" colspan="3">
                                            SUB-TOTAL
                                        </td>

                                        <td align="center" style="border-top:1px solid black;">
                                            {{ $total_lots }}
                                        </td>

                                        <td class="amount-col" style="border-top:1px solid black;">
                                            {{ number_format($total_lot_price, 2) }}
                                        </td>

                                        <td class="amount-col" style="border-top:1px solid black;">
                                            {{ number_format($total_doc_fee, 2) }}
                                        </td>

                                        <td class="amount-col" style="border-top:1px solid black;">
                                            {{ number_format($total_pcf, 2) }}
                                        </td>

                                        <td class="amount-col" style="border-top:1px solid black;">
                                            {{ number_format($total_sales, 2) }}
                                        </td>

                                    </tr>

                                @endif

                                @php
                                    $total_group_lots += $total_lots;
                                    $total_group_lot_price += $total_lot_price;
                                    $total_group_doc_fee_price += $total_doc_fee;
                                    $total_group_pcf += $total_pcf;
                                    $total_group_sales += $total_sales;
                                @endphp

                            @endforeach

                        @endforeach

                    </tbody>

                    <tfoot>

                        @if ($mother_key == 'LOT')

                            <tr class="col_sub_total">

                                <td align="right" colspan="3">
                                    TOTAL
                                </td>

                                <td align="center" style="border-top:1px solid black;">
                                    {{ $total_group_lots }}
                                </td>

                                <td class="amount-col" style="border-top:1px solid black;">
                                    {{ number_format($total_group_lot_price, 2) }}
                                </td>

                                <td class="amount-col" style="border-top:1px solid black;">
                                    {{ number_format($total_group_doc_fee_price, 2) }}
                                </td>

                                <td class="amount-col" style="border-top:1px solid black;">
                                    {{ number_format($total_group_pcf, 2) }}
                                </td>

                                <td class="amount-col" style="border-top:1px solid black;">
                                    {{ number_format($total_group_sales, 2) }}
                                </td>

                            </tr>

                        @endif

                    </tfoot>

                </table>

                <div class="page-break"></div>

        @endforeach

    @endforeach

        <table style="width:100%; border-collapse:collapse; table-layout:fixed;">

            <thead>

                <tr>

                    <th colspan="9" style="text-align:left; border:none;">

                        <div class="header-title">
                            {{ $header['title'] }}
                        </div>

                        <div class="header-branch">
                            {{ $header['branch_details']->BrLoc }}
                        </div>

                        <div class="header-period">
                            {{ $header['period_covered'] }}
                        </div>

                    </th>

                </tr>

                <tr>

                    <th colspan="1" style="text-align:center; border:1px solid black; font-size: 12px;">
                        Account Code
                    </th>

                    <th colspan="4" style="text-align:center; border:1px solid black; font-size: 12px;">
                        Account Name
                    </th>

                    <th colspan="2" style="text-align:center; border:1px solid black; font-size: 12px;">
                        Debit
                    </th>

                    <th colspan="2" style="text-align:center; border:1px solid black; font-size: 12px;">
                        Credit
                    </th>

                </tr>

            </thead>

            <tbody>

                @foreach ($account as $entry_key => $entries)

                    {{-- GROUP HEADER --}}
                    <tr>

                        <td colspan="9" style="text-align:left; font-size: 12px;">

                            <u>
                                <b>{{ $entry_key }}</b>
                            </u>

                        </td>

                    </tr>

                    {{-- ENTRIES --}}
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp

                    @foreach ($entries as $entry)

                        <tr>
                            <td>{{ $entry->account_code }}</td>
                            <td colspan="4">{{ $entry->account_name }}</td>
                            <td colspan="2" class="text-right">
                                {{ $entry->cdebit != 0 ? number_format((float) $entry->cdebit, 2) : '' }}
                            </td>
                            <td colspan="2" class="text-right">
                                {{ $entry->ccredit != 0 ? number_format((float) $entry->ccredit, 2) : '' }}
                            </td>
                        </tr>
                        @php
                            $total_debit += $entry->cdebit ? number_format((float) $entry->cdebit, 2) : 0;
                            $total_credit += $entry->ccredit ? number_format((float) $entry->ccredit, 2) : 0;
                        @endphp

                    @endforeach

                    {{-- SUBTOTAL PER GROUP --}}
                    <tr>

                        <td colspan="5" style="text-align:right; font-weight:bold;">
                        </td>

                        <td colspan="2" style="text-align:right; border-top:1px solid black;font-size: 12px;">
                            <b>{{ number_format($totalDebit, 2) }}</b>
                        </td>

                        <td colspan="2" style="text-align:right; border-top:1px solid black;font-size: 12px;">
                            <b>{{ number_format($totalCredit, 2) }}</b>
                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    </page>
</body>

</html>
