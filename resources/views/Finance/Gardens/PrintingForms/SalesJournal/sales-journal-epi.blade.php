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
        @page {
            margin: 20px 25px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
        }

        footer {
            position: fixed;
            bottom: -45px;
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
            word-wrap: break-word;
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

        tfoot tr td {
            font-size: 11px;
        }

        tr,
        th {
            font-size: 10px;
            padding: 2px 3px;
            box-sizing: border-box;
        }

        th {
            vertical-align: middle;
        }

        .section-title {
            padding: 8px 0;
            font-size: 13px;
            letter-spacing: 2px;
            text-align: center;
        }

        .area-title,
        .book-title {
            font-size: 12px;
            padding: 5px 0;
        }

        .area-title {
            text-align: left;
        }

        .book-title {
            text-align: right;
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

        td {
            overflow: hidden;
            white-space: nowrap;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .col-date {
            width: 6%;
        }

        .col-contract {
            width: 8%;
        }

        .col-name {
            width: 18%;
        }

        .col-cat {
            width: 6%;
        }

        .col-lots {
            width: 4%;
        }

        .col-amount {
            width: 9%;
        }

        .col-remarks {
            width: 9%;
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
                $total_group_misc = 0;
            @endphp
            <page backtop="5mm" backbottom="5mm" backleft="1mm" backright="1mm">
                <table style="width:100%; border-collapse:collapse; table-layout:fixed;">
                    <thead>
                        <tr>
                            <th colspan="11" style="border:none; padding-bottom:8px; text-align:left;">
                                <div class="header-title">{{ $header['title'] }}</div>
                                <div class="header-branch">{{ $header['branch_details']->BrLoc }}</div>
                                <div class="header-period">{{ $header['period_covered'] }}</div>
                            </th>
                        </tr>
                        @if ($mother_key != 'ACCOUNT')
                            <tr>
                                <th colspan="11">{{ $mother_key }}</th>
                            </tr>
                        @endif
                        <tr>
                            <th rowspan="2" class="col-date text-center" style="border:1px solid black;">Date</th>
                            <th rowspan="2" class="col-contract text-center" style="border:1px solid black;">Contract No.</th>
                            <th rowspan="2" class="col-name text-center" style="border:1px solid black;">Buyer's Name</th>
                            <th rowspan="2" class="col-cat text-center" style="border:1px solid black;">Category</th>
                            <th rowspan="2" class="col-lots text-center" style="border:1px solid black;"># of<br>Lots</th>
                            <th colspan="2" class="text-center" style="border:1px solid black;">Contract Receivable</th>
                            <th rowspan="2" class="col-amount text-center" style="border:1px solid black;">PCF</th>
                            <th rowspan="2" class="col-amount text-center" style="border:1px solid black;">Misc Income</th>
                            <th rowspan="2" class="col-amount text-center" style="border:1px solid black;">Due to EPI</th>
                            <th rowspan="2" class="col-remarks text-center" style="border:1px solid black;">Remarks</th>
                        </tr>
                        <tr>
                            <th class="col-amount text-center" style="border:1px solid black; font-size:9px;">Lot Price</th>
                            <th class="col-amount text-center" style="border:1px solid black; font-size:9px;">Doc Fee</th>
                        </tr>
                        <tr>
                            <th colspan="11" class="section-title">
                                <b><u>{{ strtoupper($child_key) }}</u></b>
                            </th>
                        </tr>
                    </thead>
                    @foreach ($areas as $area_key => $books)
                        @php
                            $total_lots = 0;
                            $total_lot_price = 0;
                            $total_doc_fee = 0;
                            $total_pcf = 0;
                            $total_sales = 0;
                            $total_misc = 0;
                        @endphp
                        @foreach ($books as $book_name => $lots)

                            <thead>
                                <tr>
                                    <th colspan="6" class="area-title"><b>AREA: {{ strtoupper($area_key) }}</b></th>
                                    <th colspan="5" class="book-title"><b>BOOK: {{ strtoupper($book_name) }}</b></th>
                                </tr>
                            </thead>
                            <tbody>

                                @if ($mother_key != 'ACCOUNT')

                                    @foreach ($lots as $lot)

                                        <tr>
                                            <td class="text-center">{{ $lot->contract_date }}</td>
                                            <td class="text-center">{{ $lot->contract_number }}</td>
                                            <td class="text-left">{{ $lot->buyer }}</td>
                                            <td class="text-center">{{ $lot->category }}</td>
                                            <td class="text-center">{{ $lot->no_of_lots > 0 ? $lot->no_of_lots : '-' }}</td>
                                            <td class="text-right">{{ $lot->lot_price > 0 ? number_format($lot->lot_price, 2) : '-' }}</td>
                                            <td class="text-right">{{ $lot->doc_fee > 0 ? number_format($lot->doc_fee, 2) : '-' }}</td>
                                            <td class="text-right">{{ $lot->pcf > 0 ? number_format($lot->pcf, 2) : '-' }}</td>
                                            <td class="text-right">{{ $lot->inst_area_misc > 0 ? number_format($lot->inst_area_misc, 2) : '-' }}
                                            </td>
                                            <td class="text-right">{{ $lot->sales > 0 ? number_format($lot->sales, 2) : '-' }}</td>
                                            <td class="text-center">{{ $lot->remarks }}</td>
                                        </tr>
                                        @php
                                            $total_lots += $lot->no_of_lots ?: 0;
                                            $total_lot_price += $lot->lot_price ?: 0;
                                            $total_doc_fee += $lot->doc_fee ?: 0;
                                            $total_pcf += $lot->pcf ?: 0;
                                            $total_sales += $lot->sales ?: 0;
                                            $total_misc += $lot->inst_area_misc ?: 0;
                                        @endphp
                                    @endforeach

                                @endif
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-right"><b>SUBTOTAL</b></td>
                                    <td class="text-center" style="border-top:1px solid black;"><b>{{ $total_lots }}</b></td>
                                    <td class="text-right" style="border-top:1px solid black;">
                                        <b>{{ number_format($total_lot_price, 2) }}</b>
                                    </td>
                                    <td class="text-right" style="border-top:1px solid black;">
                                        <b>{{ number_format($total_doc_fee, 2) }}</b>
                                    </td>
                                    <td class="text-right" style="border-top:1px solid black;"><b>{{ number_format($total_pcf, 2) }}</b>
                                    </td>
                                    <td class="text-right" style="border-top:1px solid black;">
                                        <b>{{ number_format($total_misc, 2) }}</b>
                                    </td>
                                    <td class="text-right" style="border-top:1px solid black;">
                                        <b>{{ number_format($total_sales, 2) }}</b>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endforeach
                        @php
                            $total_group_lots += $total_lots;
                            $total_group_lot_price += $total_lot_price;
                            $total_group_doc_fee_price += $total_doc_fee;
                            $total_group_pcf += $total_pcf;
                            $total_group_sales += $total_sales;
                            $total_group_misc += $total_misc;
                        @endphp
                    @endforeach
                    <tfoot>
                        @if ($mother_key == 'LOT')
                            <tr>
                                <td colspan="4" class="text-right"><b>TOTAL:</b></td>
                                <td class="text-center" style="border-top:1px solid black;">
                                    <b>{{ $total_group_lots }}</b>
                                </td>
                                <td class="text-right" style="border-top:1px solid black;">
                                    <b>{{ number_format($total_group_lot_price, 2) }}</b>
                                </td>
                                <td class="text-right" style="border-top:1px solid black;">
                                    <b>{{ number_format($total_group_doc_fee_price, 2) }}</b>
                                </td>
                                <td class="text-right" style="border-top:1px solid black;">
                                    <b>{{ number_format($total_group_pcf, 2) }}</b>
                                </td>
                                <td class="text-right" style="border-top:1px solid black;">
                                    <b>{{ number_format($total_group_misc, 2) }}</b>
                                </td>
                                <td class=" text-right" style="border-top:1px solid black;">
                                    <b>{{ number_format($total_group_sales, 2) }}</b>
                                </td>
                                <td></td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </page>
            <div style="page-break-after: always;"></div>
        @endforeach
    @endforeach


    {{-- ACCOUNT PAGE (UNCHANGED STYLE) --}}
    <page backtop="5mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @foreach ($account as $entryName => $entries)

            <table style="width:100%; border-collapse:collapse; table-layout:fixed;">

                <thead>
                    <tr>
                        <th colspan="4" style="text-align:left; border:none;">
                            <div class="header-title">{{ $header['title'] }}</div>
                            <div class="header-branch"><b>{{ strtoupper($header['branch_details']->BrLoc) }}</b></div>
                            <div class="header-period"><b>{{ $header['period_covered'] }}</b></div>
                        </th>
                    </tr>

                    <tr>
                        <th width="20%" style="text-align:center; border:1px solid #000;">Account Code</th>
                        <th width="40%" style="text-align:center; border:1px solid #000;">Account Name</th>
                        <th width="20%" style="text-align:center; border:1px solid #000;">Debit</th>
                        <th width="20%" style="text-align:center; border:1px solid #000;">Credit</th>
                    </tr>

                    <tr>
                        <th colspan="4" style="text-align:left;">
                            <u><b>{{ $entryName }}</b></u>
                        </th>
                    </tr>s
                </thead>

                <tbody>

                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp

                    @foreach ($entries as $entry)

                        <tr>
                            <td>{{ $entry->account_code }}</td>
                            <td>{{ $entry->account_name }}</td>
                            <td class="text-right">{{ $entry->cdebit ? number_format($entry->cdebit, 2) : '' }}</td>
                            <td class="text-right">{{ $entry->ccredit ? number_format($entry->ccredit, 2) : '' }}</td>
                        </tr>

                        @php
                            $totalDebit += $entry->cdebit;
                            $totalCredit += $entry->ccredit;
                        @endphp

                    @endforeach

                    <tr>
                        <td colspan="2" style="text-align:right; font-weight:bold;">TOTAL</td>
                        <td style="text-align:right; border-top:1px solid black;"><b>{{ number_format($totalDebit, 2) }}</b>
                        </td>
                        <td style="text-align:right; border-top:1px solid black;">
                            <b>{{ number_format($totalCredit, 2) }}</b>
                        </td>
                    </tr>

                </tbody>

            </table>

        @endforeach

    </page>

</body>

</html>