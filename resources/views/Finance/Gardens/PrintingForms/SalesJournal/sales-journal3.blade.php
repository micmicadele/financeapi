<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ strtoupper($header['branch_details']->BrLoc) }} |
    {{ $header['title'] . strtoupper($header['period_covered']) }}
</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 30px 25px;
        }

        .cut-header {
            position: fixed;
            top: 0mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        header {
            position: fixed;
            top: -20mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        hr {
            border: none;
            height: 1px;
            background-color: black;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            /* content: "Page " counter(page) " of " counter(pages); */
            content: "Page " counter(page) "

        }

        .page-break {
            page-break-before: always;
            page-break-after: always;

        }
    </style>

</head>

<body>
@include('Finance.components.page-footer')
    @php
        $row_count = 0;

        $previous_key = '';
        $previous_area = '';
        $is_first_page = true;
    @endphp
    @foreach ($body as $mother_key => $mother_array)
        {{-- TOTAL LOTS (FOR PAGE BREAK) --}}

        {{-- transaction type loop --}}
        @foreach ($mother_array as $child_key => $child_array)
            {{-- TOTAL LOTS (FOR PAGE BREAK) --}}
            @php
                $current_key = $child_key;
                $previous_child_key = '';
                $total_group_lots = 0;
                $total_group_lot_price = 0;
                $total_group_doc_fee_price = 0;
                $total_group_pcf = 0;
                $total_group_sales = 0;
                $area_count = 0;
                $mother_count = 0;
            @endphp
            @foreach ($child_array as $br_name => $lot)

                @php
                    $total_area_count = count($lot);
                    $area_count_per_page = 0;
                    $row_count_per_area = 1;
                @endphp

                @foreach ($lot as $area_key => $lots)
                    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
                         <table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:15mm;">
                                 @if ($child_key !== $previous_child_key && $previous_key !== '' && !in_array($area_key, ['CLOSING ENTRY']))
                                    @php
                                        $row_count = 1;
                                        $area_count = 0;
                                        $mother_count = count($mother_array);
                                    @endphp
                                    <div style="page-break-after:always;"></div>
                                @endif
                        @if ($mother_key == 'LOT')
                            @include('Finance.Gardens.PrintingForms.SalesJournal.components.lot-header-main', [
                                'header' => $header,
                                'type' => 'BOOK',
                                'brname' => $br_name,
                                'areacount' => $area_count,
                                'first' => $is_first_page,
                            ])
                        @elseif ($mother_key == 'ACCOUNT')
                            @include('Finance.Gardens.PrintingForms.SalesJournal.components.account-header-main', [
                                'header' => $header,
                                'type' => 'BOOK',
                                'brname' => $br_name,
                                'areacount' => $area_count,
                                'first' => $is_first_page,
                            ])
                        @else
                            @include('Finance.Gardens.PrintingForms.SalesJournal.components.triv-header-main', [
                                'header' => $header,
                                'type' => 'BOOK',
                                'brname' => $br_name,
                                'areacount' => $area_count,
                                'first' => $is_first_page,
                            ])
                        @endif

                            @if ($child_key != $previous_child_key && $child_key !== 'ENTRY')
                                <tr>
                                    <td colspan="9" align='center'
                                         style="
                                                            padding-bottom: 10px;
                                                            font-size: 13px;
                                                            letter-spacing: 3px;
                                                            text-align: center;
                                                            position: relative;
                                                            {{ $is_first_page ? 'padding-top: 40px;' : 'padding-top: 10px;' }}
                                                        ">
                                        <b><u>{{ strtoupper($child_key) }}</u></b>
                                </tr>
                                @php
                                    $row_count = 5;
                                @endphp
                            @endif
                            @if ($mother_key != 'ACCOUNT')
                                @if ($area_key != $previous_key)
                                    @php
                                        $area_count += 1;
                                        $area_count_per_page += 1;
                                    @endphp
                                @endif

                                <tr>
                                    <td align='left' style="font-size: 13px;" colspan="9">
                                        <b>{{ $mother_key == 'LOT' ? 'AREA: ' . strtoupper($area_key) : '' }}</b>
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td align='left' style="font-size: 13px;" colspan="9">
                                        <b><span style="text-decoration: underline;">{{ strtoupper($area_key) }}</span></b>
                                    </td>
                                </tr>
                            @endif
                            {{-- lot loop --}}
                            @php
                                $total_lots = 0;
                                $total_lot_price = 0;
                                $total_doc_fee = 0;
                                $total_pcf = 0;
                                $total_sales = 0;

                                $total_debit = 0;
                                $total_credit = 0;
                                $total_rows = count($lots);
                            @endphp

                                            @if ($mother_key == 'LOT')
                                                    @foreach ($lots as $lot)
                                                            <tr>
                                                                <td align='center' width="20mm">{{ $lot->contract_date }}</td>
                                                                <td align='center' width="22mm">{{ $lot->contract_number }}</td>
                                                                <td align='left' width="55mm">{{ $lot->buyer }}</td>
                                                                <td align='center' width="10mm">
                                                                    @if ($mother_key == 'LOT')
                                                                        {{ $lot->no_of_lots > 0 ? $lot->no_of_lots : '-' }}
                                                                    @else
                                                                        &nbsp;
                                                                    @endif

                                                                </td>
                                                                <td align='right' width="20mm">
                                                                    @if ($mother_key == 'LOT')
                                                                        {{ $lot->lot_price > 0 ? number_format($lot->lot_price, 2) : '-' }}
                                                                    @else
                                                                        &nbsp;
                                                                    @endif

                                                                </td>
                                                                <td align='right' width="20mm">
                                                                    {{ $lot->doc_fee > 0 ? number_format($lot->doc_fee, 2) : '-' }}
                                                                </td>
                                                                <td align='right' width="20mm">
                                                                    @if ($mother_key == 'LOT')
                                                                        {{ $lot->pcf > 0 ? number_format($lot->pcf, 2) : '-' }}
                                                                    @else
                                                                        &nbsp;
                                                                    @endif

                                                                </td>
                                                                <td align='right' width="20mm">
                                                                    {{ $lot->sales > 0 ? number_format($lot->sales, 2) : '-' }}
                                                                </td>
                                                                <td align='center' width="10mm">{{ $lot->remarks }}</td>
                                                            </tr>
                                                            @php

                                                                $total_lots += $lot->no_of_lots > 0 ? $lot->no_of_lots : 0;
                                                                $total_lot_price += $lot->lot_price > 0 ? $lot->lot_price : 0;
                                                                $total_doc_fee += $lot->doc_fee > 0 ? $lot->doc_fee : 0;
                                                                $total_pcf += $lot->pcf > 0 ? $lot->pcf : 0;
                                                                $total_sales += $lot->sales > 0 ? $lot->sales : 0;
                                                                $previous_child_key = $child_key;
                                                                // total rows
                                                                $row_count += 1;
                                                                if ($area_key != $previous_area && $previous_area) {
                                                                    $row_count_per_area += 1;
                                                                } else {
                                                                    $row_count_per_area = 1;
                                                                }
                                                            @endphp

                                                             @if (($area_count_per_page > 7 || ($row_count > 58 && $total_rows != 58)))
                                                                    @php
                                                                        $row_count = 1;
                                                                        $area_count_per_page = 0;
                                                                    @endphp

                                                                    {{-- end table --}}
                                                                </table>
                                                                @if ($mother_key == 'LOT')
                                                                    {{-- Footer --}}
                                                                    @include('Finance.Gardens.PrintingForms.SalesJournal.components.lot-header-page-cut', [
                                                                        'header' => $header,
                                                                        'mother_key' => $mother_key,
                                                                    ])
                                                                @else
                                                                    {{-- Footer --}}
                                                                    @include('Finance.Gardens.PrintingForms.SalesJournal.components.triv-header-page-cut', [
                                                                        'header' => $header,
                                                                        'mother_key' => $mother_key,
                                                                    ])
                                                                @endif
                                                            @endif

                                                        {{-- end lot loop --}}
                                                    @endforeach
                                                      <tr>
                                                    <td align='right' colspan="3"><b>SUB-TOTAL</b></td>
                                                    <td align='center' style="border-top: 1px solid black;">{{ $total_lots }}</td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_lot_price > 0 ? number_format($total_lot_price, 2) : '0.0' }}
                                                    </td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_doc_fee > 0 ? number_format($total_doc_fee, 2) : '0.0' }}
                                                    </td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_pcf > 0 ? number_format($total_pcf, 2) : '0.0' }}
                                                    </td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_sales > 0 ? number_format($total_sales, 2) : '0.0' }}
                                                    </td>
                                                </tr>
                                            @elseif ($mother_key == 'TRIVANTAGE')
                                                            @foreach ($lots as $lot)
                                                                    <tr>
                                                                        <td align='center' width="20mm">{{ $lot->contract_date }}</td>
                                                                        <td align='center' width="30mm">{{ $lot->contract_number }}</td>
                                                                        <td align='left' width="55mm">{{ $lot->buyer }}</td>
                                                                        <td align='right' width="30mm">
                                                                                {{ $lot->doc_fee > 0 ? number_format($lot->doc_fee, 2) : '-' }}
                                                                        </td>
                                                                        <td align='right' width="30mm">
                                                                            {{ $lot->sales > 0 ? number_format($lot->sales, 2) : '-' }}
                                                                        </td>
                                                                        <td align='right' width="30mm">{{ $lot->remarks }}</td>
                                                                    </tr>
                                                                    @php

                                                                        $total_lots += $lot->no_of_lots > 0 ? $lot->no_of_lots : 0;
                                                                        $total_lot_price += $lot->lot_price > 0 ? $lot->lot_price : 0;
                                                                        $total_doc_fee += $lot->doc_fee > 0 ? $lot->doc_fee : 0;
                                                                        $total_pcf += $lot->pcf > 0 ? $lot->pcf : 0;
                                                                        $total_sales += $lot->sales > 0 ? $lot->sales : 0;
                                                                        $previous_child_key = $child_key;
                                                                        // total rows
                                                                        $row_count += 1;
                                                                        if ($area_key != $previous_area && $previous_area) {
                                                                            $row_count_per_area += 1;
                                                                        } else {
                                                                            $row_count_per_area = 1;
                                                                        }
                                                                    @endphp

                                                                     @if (($area_count_per_page > 7 || ($row_count > 58 && $total_rows != 58)))
                                                                            @php
                                                                                $row_count = 1;
                                                                                $area_count_per_page = 0;
                                                                            @endphp

                                                                            {{-- end table --}}
                                                                        </table>
                                                                            {{-- Footer --}}
                                                                            @include('Finance.Gardens.PrintingForms.SalesJournal.components.triv-header-page-cut', [
                                                                                'header' => $header,
                                                                                'mother_key' => $mother_key,
                                                                            ])
                                                                    @endif

                                                                {{-- end lot loop --}}
                                                            @endforeach
                                                      <tr>
                                                    <td align='right' colspan="3"><b>SUB-TOTAL</b></td>
                                                    <td align='center' style="border-top: 1px solid black;">{{ $total_lots }}</td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_lot_price > 0 ? number_format($total_lot_price, 2) : '0.0' }}
                                                    </td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_doc_fee > 0 ? number_format($total_doc_fee, 2) : '0.0' }}
                                                    </td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_pcf > 0 ? number_format($total_pcf, 2) : '0.0' }}
                                                    </td>
                                                    <td align='right' style="border-top: 1px solid black;">
                                                        {{ $total_sales > 0 ? number_format($total_sales, 2) : '0.0' }}
                                                    </td>
                                                </tr>
                                            @else
                                                @foreach ($lots as $lot)
                                                    <tr>
                                                        <td align='left' colspan="2" width="25mm">{{ $lot->account_code }}</td>
                                                        <td align='left' colspan="4" width="50mm">{{ $lot->account_name }}</td>
                                                        <td align='right' colspan="2" width="20mm">{{ $lot->cdebit > 0 ? number_format($lot->cdebit, 2) : '-'}}</td>
                                                        <td align='right' colspan="2" width="20mm">{{ $lot->ccredit > 0 ? number_format($lot->ccredit, 2) : '-' }}
                                                        </td>

                                                    </tr>
                                                    @php

                                                        $total_debit += $lot->cdebit;
                                                        $total_credit += $lot->ccredit;

                                                        // total rows
                                                        $row_count += 1;
                                                    @endphp
                                                @endforeach
                                                <tr>
                                                    <td colspan="6">&nbsp;</td>
                                                    <td colspan="12">
                                                        <hr />
                                                    </td>
                                                    <td>&nbsp; </td>
                                                </tr>
                                                <tr>
                                                    <td align='right' colspan="6"><b>SUB-TOTAL</b></td>
                                                    <td align='right' colspan="2">{{ $total_debit > 0 ? number_format($total_debit, 2) : '0.0' }}</td>
                                                    <td align='right' colspan="2">{{ $total_credit > 0 ? number_format($total_credit, 2) : '0.0' }}</td>
                                                    <td>&nbsp; </td>
                                                </tr>
                                            @endif
                                        @php
                                            // total rows

                                            $total_group_lots += $total_lots;
                                            $total_group_lot_price += $total_lot_price;
                                            $total_group_doc_fee_price += $total_doc_fee;
                                            $total_group_pcf += $total_pcf;
                                            $total_group_sales += $total_sales;

                                            $row_count += 5;

                                        @endphp
                                        {{-- end area loop --}}


                                        @if ($mother_key != 'ACCOUNT' && $area_count == $total_area_count)
                                            <tr>
                                                <td align='right' colspan="3"><b>TOTAL</b></td>
                                                <td align='center' style='border-top: 1px solid black;'>
                                                    @if ($mother_key == 'LOT')
                                                        {{ $total_group_lots }}
                                                    @else
                                                        &nbsp;
                                                    @endif
                                                </td>
                                                <td align='right' style='border-top: 1px solid black;'>
                                                    @if ($mother_key == 'LOT')
                                                        {{ $total_group_lot_price > 0 ? number_format($total_group_lot_price, 2) : '0.0' }}
                                                    @else
                                                        &nbsp;
                                                    @endif

                                                </td>
                                                <td align='right' style='border-top: 1px solid black;'>
                                                    {{ $total_group_doc_fee_price > 0 ? number_format($total_group_doc_fee_price, 2) : '0.0' }}
                                                </td>
                                                <td align='right' style='border-top: 1px solid black;'>
                                                    @if ($mother_key == 'LOT')
                                                        {{ $total_group_pcf > 0 ? number_format($total_group_pcf, 2) : '0.0' }}
                                                    @else
                                                        &nbsp;
                                                    @endif
                                                </td>
                                                <td align='right' style='border-top: 1px solid black;'>
                                                {{ $total_group_sales > 0 ? number_format($total_group_sales, 2) : '0.0' }}</td>
                                                <td>&nbsp; </td>
                                            </tr>
                                        @endif
                                        {{-- Footer --}}
                                        </table>
                                    </page>
                                    @php
                                        $previous_area = $area_key;
                                        $is_first_page = false;
                                    @endphp
                @endforeach
            @endforeach
                    @php
                        $row_count += 1;
                        $previous_key = $current_key;
                    @endphp
                    {{-- end transaction type loop --}}
        @endforeach
            @php
                $row_count = 0;
            @endphp
            {{-- end all transaction loops --}}
    @endforeach
</body>

</html>
