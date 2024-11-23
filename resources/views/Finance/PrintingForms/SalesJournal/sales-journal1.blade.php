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
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        hr {
            style=" border: none;
               height: 2px;
               background-color: black;"
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>

    @php
        $row_count = 0;

        $previous_key = '';
    @endphp
    @foreach ($body as $mother_key => $mother_array)
            {{-- TOTAL LOTS (FOR PAGE BREAK) --}}

            {{-- transaction type loop --}}
            @foreach ($mother_array as $child_key => $child_array)
                        {{-- TOTAL LOTS (FOR PAGE BREAK) --}}
                        @php
                            $current_key = $child_key;

                            $total_group_lots = 0;
                            $total_group_lot_price = 0;
                            $total_group_doc_fee_price = 0;
                            $total_group_pcf = 0;
                            $total_group_sales = 0;
                        @endphp

                        <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
                            @if ($current_key !== $previous_key && $previous_key !== '')
                                @php
                                    $row_count = 1;
                                @endphp
                                <div style="page-break-after:always;"></div>
                            @endif

                            @if ($mother_key == 'LOT')
                                @include('Finance.PrintingForms.SalesJournal.components.lot-header-main', [
                                    'header' => $header,
                                    'brcode' => $branch_code,
                                ])
                            @else
                                @include('Finance.PrintingForms.SalesJournal.components.triv-header-main', [
                                    'header' => $header,
                                ])
                            @endif
                            <table
                                style="font-size:9px; position:relative; width:255mm; height:7mm; left:0mm; top:27mm; font-size:12px;">
                                <tr>
                                    <td colspan="9" align='center' style="font-size: 13px; letter-spacing: 3px;">
                                        <b><u>{{ strtoupper($child_key) }}</u></b>
                                    </td>
                                </tr>

                                @foreach ($child_array as $area_key => $lots)
                                    <tr>
                                        <td align='left' style="font-size: 13px;" colspan="9">
                                            <b>{{ $mother_key == 'LOT' ? 'AREA: ' . strtoupper($area_key) : '' }}</b>
                                        </td>
                                    </tr>
                                    {{-- lot loop --}}
                                    @php
                                        $total_lots = 0;
                                        $total_lot_price = 0;
                                        $total_doc_fee = 0;
                                        $total_pcf = 0;
                                        $total_sales = 0;

                                        $total_rows = count($lots);
                                    @endphp

                                    @foreach ($lots as $lot)
                                        <tr>
                                            <td align='center' width="20mm">{{ $lot->contract_date }}</td>
                                            <td align='center' width="30mm">{{ $lot->contract_number }}</td>
                                            <td align='left' width="65mm">{{ $lot->buyer }}</td>
                                            <td align='center' width="15mm">
                                                @if ($mother_key == 'LOT')
                                                    {{ $lot->no_of_lots > 0 ? $lot->no_of_lots : '-' }}
                                                @else
                                                    &nbsp;
                                                @endif

                                            </td>
                                            <td align='right' width="25mm">
                                                @if ($mother_key == 'LOT')
                                                    {{ $lot->lot_price > 0 ? number_format($lot->lot_price, 2) : '-' }}
                                                @else
                                                    &nbsp;
                                                @endif

                                            </td>
                                            <td align='right' width="25mm">
                                                {{ $lot->doc_fee > 0 ? number_format($lot->doc_fee, 2) : '-' }}
                                            </td>
                                            <td align='right' width="25mm">
                                                @if ($mother_key == 'LOT')
                                                    {{ $lot->pcf > 0 ? number_format($lot->pcf, 2) : '-' }}
                                                @else
                                                    &nbsp;
                                                @endif

                                            </td>
                                            <td align='right' width="25mm">
                                                {{ $lot->sales > 0 ? number_format($lot->sales, 2) : '-' }}
                                            </td>
                                            <td align='left' width="30mm">{{ $lot->remarks }}</td>
                                        </tr>
                                        @php

                                            $total_lots += $lot->no_of_lots > 0 ? $lot->no_of_lots : 0;
                                            $total_lot_price += $lot->lot_price > 0 ? $lot->lot_price : 0;
                                            $total_doc_fee += $lot->doc_fee > 0 ? $lot->doc_fee : 0;
                                            $total_pcf += $lot->pcf > 0 ? $lot->pcf : 0;
                                            $total_sales += $lot->sales > 0 ? $lot->sales : 0;

                                            // total rows
                                            $row_count += 1;
                                        @endphp

                                        @if ($row_count > 24 && $total_rows != 24)
                                            @php
                                                $row_count = 1;
                                            @endphp

                                            {{-- end table --}}
                            </table>
                            @if ($mother_key == 'LOT')
                                {{-- Footer --}}
                                @include('Finance.PrintingForms.SalesJournal.components.lot-header-page-cut', [
                                    'header' => $header,
                                    'mother_key' => $mother_key,
                                ])
                            @else
                                {{-- Footer --}}
                                @include('Finance.PrintingForms.SalesJournal.components.triv-header-page-cut', [
                                    'header' => $header,
                                    'mother_key' => $mother_key,
                                ])
                            @endif
                    @endif

                    {{-- end lot loop --}}
                @endforeach
                @if ($mother_key == 'LOT')
                    <tr>
                        <td colspan="3">&nbsp;</td>
                        <td colspan="5">
                            <hr />
                        </td>
                        <td>&nbsp; </td>
                    </tr>
                    <tr>
                        <td align='right' colspan="3"><b>SUB-TOTAL</b></td>
                        <td align='center'>{{ $total_lots }}</td>
                        <td align='right'>
                            {{ $total_lot_price > 0 ? number_format($total_lot_price, 2) : '0.0' }}
                        </td>
                        <td align='right'>{{ $total_doc_fee > 0 ? number_format($total_doc_fee, 2) : '0.0' }}</td>
                        <td align='right'>
                            {{ $total_pcf > 0 ? number_format($total_pcf, 2) : '0.0' }}</td>
                        <td align='right'>{{ $total_sales > 0 ? number_format($total_sales, 2) : '0.0' }}</td>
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

                    $row_count += 3;
                @endphp
                {{-- end area loop --}}
                @endforeach

                <tr>
                    <td colspan="3">&nbsp;</td>
                    <td colspan="5">
                        <hr />
                    </td>
                    <td>&nbsp; </td>
                </tr>
                <tr>
                    <td align='right' colspan="3"><b>TOTAL</b></td>
                    <td align='center'>
                        @if ($mother_key == 'LOT')
                            {{ $total_group_lots }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                    <td align='right'>
                        @if ($mother_key == 'LOT')
                            {{ $total_group_lot_price > 0 ? number_format($total_group_lot_price, 2) : '0.0' }}
                        @else
                            &nbsp;
                        @endif

                    </td>
                    <td align='right'>
                        {{ $total_group_doc_fee_price > 0 ? number_format($total_group_doc_fee_price, 2) : '0.0' }}
                    </td>
                    <td align='right'>
                        @if ($mother_key == 'LOT')
                            {{ $total_group_pcf > 0 ? number_format($total_group_pcf, 2) : '0.0' }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                    <td align='right'>{{ $total_group_sales > 0 ? number_format($total_group_sales, 2) : '0.0' }}</td>
                    <td>&nbsp; </td>
                </tr>

                </table>

                {{-- Footer --}}
                @include('Finance.components.page-footer', ['footer_remarks' => ''])
                </page>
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
