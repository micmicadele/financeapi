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
                @php
                    $logo = 'eg_logo.png';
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
                <tr>
                    <td colspan="6">
                        <table style="font-size: 14px; width: 100%;">
                            <td style="text-align: left; vertical-align: top; width: 70%;">
                                <img src="{{ $logo }}" width="250" height="60" />
                                <div style="font-weight: bold; text-transform: uppercase;">
                                    REPLENISHMENT OF PETTY CASH FUND
                                </div>
                                <div style="text-transform: uppercase;">
                                    {{ trim($header->branch->branch_location) }}
                                </div>

                            </td>
                            <td style="text-align: center; vertical-align: bottom; width: 30%;">
                                <div>
                                    <b> NO. {{ trim($header->rrfnum) }}</b>
                                </div>
                            </td>
                        </table>
                    </td>
                </tr>

                @include('Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.components.pcv-header')

                {{-- data --}}
                @php
                    $row_count = 0;
                    $total_vp = 0;
                @endphp

                @foreach ($body as $data)
                    @if (count($data->details) > 0)
                        @php $row_count++; @endphp
                        @if ($row_count > 0 && $row_count % 26 === 0)
            </table>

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
                        <td width="25mm" align="center">{{ $data->details[0]->acctcode }}</td>
                        <td width="25mm" align="right" style="padding-right:2mm;">
                            {{ number_format(floatval($data->details[0]->total), 2) }}
                        </td>
                    </tr>

                    {{-- Remaining details (counted too) --}}
                    @foreach ($data->details->skip(1) as $account)
                        @php $row_count++; @endphp
                        @if ($row_count > 0 && $row_count % 26 === 0)
                </table>

                <div style="page-break-after: always;"></div>
                <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                    <table style="font-size:12px; text-align:center;">
                        @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rrf-table-header')
                        @endif
                        <tr style="font-size: 12px; line-height: 1.2;">
                            <td colspan="4"></td>
                            <td width="25mm" align="center">{{ $account->acctcode }}</td>
                            <td width="25mm" align="right" style="padding-right:2mm;">
                                {{ number_format(floatval($account->total), 2) }}
                            </td>
                        </tr>
                        @endforeach
                    @else
                        @php $row_count++; @endphp
                        @if ($row_count > 0 && $row_count % 26 === 0)
                    </table>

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

                        {{-- Summary Page --}}
                        <div style="page-break-after: always;"></div>
                        <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
                            <table style="font-size:12px; text-align:center;">
                                <tr>
                                    <td colspan="4">
                                        <table style="font-size: 14px; width: 100%;">
                                            <td>
                                                <div style="font-weight: bold; text-transform: uppercase;">REPLENISHMENT
                                                    OF REVOLVING FUND VOUCHER (SUMMARY)</div>
                                            </td>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <th width="50mm">CODE</th>
                                    <th width="160mm">ACCOUNT NAME</th>
                                    <th width="25mm">DEBIT</th>
                                    <th width="25mm">CREDIT</th>
                                </tr>
                                @php
                                    $total_debit = 0;
                                    $total_credit = 0;
                                @endphp
                                @foreach ($final as $summary)
                                    <tr style="font-size: 12px; line-height: 1.2;">
                                        <td width="48mm" align="left" style="padding-left:2mm;">
                                            {{ $summary['acctcode'] }}</td>
                                        <td width="158mm" align="left" style="padding-left:2mm;">
                                            {{ $summary['acctname'] }}</td>
                                        <td width="23mm" align="right" style="padding-right:2mm;">
                                            {{ floatval($summary['debit']) > 0 ? number_format($summary['debit'], 2) : '' }}
                                        </td>
                                        <td width="23mm" align="right" style="padding-right:2mm;">
                                            {{ floatval($summary['credit']) > 0 ? number_format($summary['credit'], 2) : '' }}
                                        </td>
                                    </tr>
                                    @php
                                        $total_debit += floatval($summary['debit']);
                                        $total_credit += floatval($summary['credit']);
                                    @endphp
                                @endforeach

                                @php
                                    $total_credit += floatval($total_vp);
                                @endphp
                                <tr style="border-top:1px solid black;">
                                    <td width="48mm" align="left" style="padding-left:2mm;">&nbsp;</td>
                                    <td width="158mm" align="left" style="padding-left:2mm;">TOTAL</td>
                                    <td width="23mm" align="right" style="padding-right:2mm;">
                                        {{ floatval($total_debit) > 0 ? number_format($total_debit, 2) : '' }}
                                    </td>
                                    <td width="23mm" align="right" style="padding-right:2mm;">
                                        {{ floatval($total_credit) > 0 ? number_format($total_credit, 2) : '' }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- Signatories --}}
                    <table border="1" width="100%"
                        style="position:fixed; font-size:12px; text-align:center; top: 175mm!important;">
                        <tr>
                            <th width="80mm">Prepared By</th>
                            <th width="80mm">Checked By</th>
                            <th width="80mm">Noted By</th>
                        </tr>
                        {{-- TODO: --}}
                        <tr>
                            <td width="80mm" style="vertical-align: bottom; height:20mm;">
                                {{-- {{ $signatories->rrfpreparedby }} --}}
                                </br>
                                {{-- {{ $signatories->rrfpreparedbyposition }} --}}
                            </td>
                            <td width="80mm" style="vertical-align: bottom; height:20mm;">
                                {{-- {{ $signatories->rrfcheckedby }} --}}
                                </br>
                                {{-- {{ $signatories->rrfcheckedbyposition }} --}}
                            </td>
                            <td width="80mm" style="vertical-align: bottom; height:20mm;">
                                {{-- {{ $signatories->rrfnotedby }} --}}
                                </br>
                                {{-- {{ $signatories->rrfnotedbyposition }} --}}
                            </td>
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
