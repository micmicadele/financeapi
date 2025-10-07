<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>RRF</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: 1px solid black;
            text-align: center;
        }

        td {
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }
    </style>
</head>

@php
    $logo = 'eg.png';
    if (trim($header->company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($header->company) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($header->company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($header->company) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($header->company) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
            @include('Finance.components.page-footer', [
                'footer_details' => [
                    'print_name' => 'Revolving Fund Voucher',
                    'covered_period' => 'RRF # ' . trim($header->rrfnum),
                    'draft' => false,
                ],
            ])

            <table style="font-size:12px; text-align:center;">
                <tr>
                    <td colspan="6">
                        <table style="font-size: 14px; width: 100%;">
                            <td style="text-align: left; vertical-align: top; width: 70%;">
                                <div style="font-weight: bold; text-transform: uppercase;">
                                    REPLENISHMENT OF PETTY CASH FUND
                                </div>
                                <img src="{{ $logo }}" width="60" height="60" />
                                <div style="text-transform: uppercase;">
                                    <b>{{ trim($header->branch->BrLoc) }}</b><br />
                                    {{ trim($header->branch->BrAddress) }}
                                </div>
                            </td>
                            <td style="text-align: center; vertical-align: bottom; width: 30%;">
                                <div>
                                    <b> NO. {{ $header->rrfnum }}</b>
                                </div>
                            </td>
                        </table>
                    </td>
                </tr>

                @include('Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.components.pcv-header')

                @php
                    $row_count = 0;
                    $total_vp = 0;
                @endphp

                @foreach ($body as $data)
                    @if (count($data->details) > 0)
                        @php $row_count++; @endphp

                        @if ($row_count > 0 && $row_count % 26 === 0)
                            {{-- </table> --}}

                            <div style="page-break-after: always;"></div>

                            <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                                <table style="font-size:12px; text-align:center;">

                                    @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                        @endif

                        <tr style="font-size: 12px; line-height: 1.2;">
                            <td width="20mm" align="center">{{ $data->pcvnum }}</td>
                            <td width="18mm" align="right" style="padding-right:2mm;">
                                {{ number_format(floatval($data->pcvamount), 2) }}
                            </td>
                            <td width="48mm" align="left" style="padding-left:2mm;">
                                {{ trim($data->payee) }}
                            </td>
                            <td width="118mm" align="left" style="padding-left:2mm;">
                                {{ trim($data->particular) }}
                            </td>
                            <td width="25mm" align="left">{{ $data->details[0]->acctcode }}</td>
                            <td width="25mm" align="right" style="padding-right:2mm;">
                                {{ number_format(floatval($data->details[0]->total), 2) }}
                            </td>
                        </tr>

                        {{-- Remaining details (counted too) --}}
                        @foreach ($data->details->skip(1) as $account)
                            @php $row_count++; @endphp
                            @if ($row_count > 0 && $row_count % 26 === 0)
                                {{-- </table> --}}

                                <div style="page-break-after: always;"></div>

                                <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                                    <table style="font-size:12px; text-align:center;">
                                        @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                            @endif
                            <tr style="font-size: 12px; line-height: 1.2;">
                                <td colspan="4"></td>
                                <td width="25mm" align="left">{{ $account->acctcode }}</td>
                                <td width="25mm" align="right" style="padding-right:2mm;">
                                    {{ number_format(floatval($account->total), 2) }}
                                </td>
                            </tr>
                        @endforeach
                    @else
                        @php $row_count++; @endphp

                        @if ($row_count > 0 && $row_count % 26 === 0)
                            {{-- </table> --}}

                            <div style="page-break-after: always;"></div>

                            <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                                <table style="font-size:12px; text-align:center;">
                                    @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                        @endif

                        <tr style="font-size: 12px; line-height: 1.2;">
                            <td width="18mm" align="right" style="padding-right:2mm;">
                                {{ number_format(floatval($data->pcvamount), 2) }}
                            </td>
                            <td width="48mm" align="left" style="padding-left:2mm;">
                                {{ trim($data->payee) }}
                            </td>
                            <td width="118mm" align="left" style="padding-left:2mm;">
                                {{ trim($data->particular) }}
                            </td>
                            <td width="25mm"></td>
                            <td width="25mm"></td>
                        </tr>
                    @endif
                @endforeach
            </table>


        </div>

        {{-- Summary Page --}}
        <div style="page-break-after: always;"></div>

        <!-- Define header and footer blocks before your content -->
        <header>
            <table style="font-size:12px; text-align:center; width: 100%;">
                <tr>
                    <td colspan="6">
                        <table style="font-size: 14px; width: 100%;">
                            <td style="text-align: left; vertical-align: top; width: 70%;">
                                <div style="font-weight: bold; text-transform: uppercase;">
                                    REPLENISHMENT OF REVOLVING FUND VOUCHER (SUMMARY)
                                </div>
                                <img src="{{ $logo }}" width="60" height="60" />
                                <div style="text-transform: uppercase;">
                                    <b>{{ trim($header->branch->BrLoc) }}</b><br />
                                    {{ trim($header->branch->BrAddress) }}
                                </div>
                            </td>
                            <td style="text-align: center; vertical-align: bottom; width: 30%;">
                                <div>
                                    <b> NO. {{ $header->rrfnum }}</b>
                                </div>
                            </td>
                        </table>
                    </td>
                </tr>
            </table>

            <table border=1 style="position:relative; font-size:11px;">
                <tr style="color:#000; font-size:12px; font-weight:800; text-align:center;">
                    <td width="80" style="padding: 0 10px">ACCOUNT CODE</td>
                    <td width="200" style="padding: 0 10px">ACCOUNT NAME</td>
                    <td width="50" style="padding: 0 10px">DEBIT</td>
                    <td width="50" style="padding: 0 10px">CREDIT</td>
                </tr>
            </table>
        </header>

        {{-- SUMMARY --}}
        <table border=1 style="position:relative; font-size:11px; top:90px;">
            @php
                $sum_debit = 0;
                $sum_credit = 0;
                $sum_counter = 0;
            @endphp

            @foreach ($final as $item)
                @php
                    $sum_counter++;
                    $sum_debit += $item['debit'] ?? 0;
                    $sum_credit += $item['credit'] ?? 0;
                @endphp

                <tr>
                    <td width="80" style="padding: 0 10px" align="left">{{ $item['acctcode'] }}</td>
                    <td width="200" style="padding: 0 10px" align="left">{{ $item['acctname'] }}</td>
                    <td width="50" style="padding: 0 10px" align="right">
                        {{ number_format($item['debit'], 2) }}
                    </td>
                    <td width="50" style="padding: 0 10px" align="right">
                        {{ number_format($item['credit'], 2) }}
                    </td>
                </tr>

                @if ($sum_counter > 25)
                    @php
                        $sum_counter = 0;
                    @endphp

                    <!-- Define header and footer blocks before your content -->
                    <header>
                        <table style="font-size:12px; text-align:center; width: 100%;">
                            <tr>
                                <td colspan="6">
                                    <table style="font-size: 14px; width: 100%;">
                                        <td style="text-align: left; vertical-align: top; width: 70%;">
                                            <div style="font-weight: bold; text-transform: uppercase;">
                                                REPLENISHMENT OF REVOLVING FUND VOUCHER (SUMMARY)
                                            </div>
                                            <img src="{{ $logo }}" width="60" height="60" />
                                            <div style="text-transform: uppercase;">
                                                <b>{{ trim($header->branch->BrLoc) }}</b><br />
                                                {{ trim($header->branch->BrAddress) }}
                                            </div>
                                        </td>
                                        <td style="text-align: center; vertical-align: bottom; width: 30%;">
                                            <div>
                                                <b> NO. {{ $header->rrfnum }}</b>
                                            </div>
                                        </td>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <table border=1 style="position:relative; font-size:11px;">
                            <tr style="color:#000; font-size:12px; font-weight:800; text-align:center;">
                                <td width="80" style="padding: 0 10px">ACCOUNT CODE</td>
                                <td width="200" style="padding: 0 10px">ACCOUNT NAME</td>
                                <td width="50" style="padding: 0 10px">DEBIT</td>
                                <td width="50" style="padding: 0 10px">CREDIT</td>
                            </tr>
                        </table>
                @endif
            @endforeach

            <tr style="font-weight: bold; border-top: 1px solid black;">
                <td></td>
                <td>TOTAL</td>
                <td align="right">{{ number_format($sum_debit, 2) }}</td>
                <td align="right">{{ number_format($sum_credit, 2) }}</td>
            </tr>

            <tr>
                <td colspan="4" style="border-top: 3px double black; font-weight: bold;">
                    <b>{{ $header['type'] }}</b>
                </td>
            </tr>
        </table>

        {{-- Signatories --}}
        <table style="position:relative; font-size:12px; margin-top:35mm;" width="100%">
            <tr>
                <th colspan="2" style="text-align: left; width: 25%; border: none;">
                    Prepared by :
                </th>
                <th colspan="2" style="text-align: left; width: 25%; border: none;">
                    Checked By :
                </th>
                <th colspan="2" style="text-align: left; width: 25%; border: none;">
                    Noted by :
                </th>
            </tr>

            <tr>
                <td colspan="2" style="width: 25%; height: 7mm; border: none;">
                    &nbsp;
                </td>
                <td colspan="2" style="width: 25%; height: 7mm; border: none;">
                    &nbsp;
                </td>
                <td colspan="2" style="width: 25%; height: 7mm; border: none;">
                    &nbsp;
                </td>
            </tr>

            <tr style="font-style: italic; font-size: 10px; text-align: center;">
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{-- {{ $signatories['sign1'] ?? '' }} --}}
                    <br />
                </td>
                <td style="border: none;"></td>
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{-- {{ $signatories['sign2'] ?? '' }} --}}
                    <br />
                </td>
                <td style="border: none;"></td>
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{-- {{ $signatories['sign3'] ?? '' }} --}}
                    <br />
                </td>
                <td style="border: none;"></td>
            </tr>
        </table>


        @include('Finance.components.page-footer', [
            'footer_details' => [
                'print_name' => 'Revolving Fund Voucher',
                'covered_period' => 'RRF # ' . trim($header->rrfnum),
                'draft' => false,
            ],
        ])

    </page>
</body>

</html>
