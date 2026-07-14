<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>PREVIEW RRF</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 15px 25px 45px 25px;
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

        table {
            border-collapse: collapse;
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

        /* Repeat the column header on every page Dompdf paginates onto */
        .detail-table thead {
            display: table-header-group;
        }

        .summary-table thead td {
            border: 1px solid black;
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

    @include('Finance.components.page-footer', [
        'footer_details' => [
            'print_name' => 'PETTY CASH VOUCHER',
            'covered_period' => 'RRF # ' . trim($header->rrfnum),
            'draft' => false,
        ],
    ])

    <table style="font-size: 14px; width: 100%;">
        <tr>
            <td style="text-align: left; vertical-align: top; width: 70%;">
                <div style="font-weight: bold; text-transform: uppercase;">
                    REPLENISHMENT OF PETTY CASH FUND
                </div>
                {{-- <img src="{{ $logo }}" width="60" height="60" /> --}}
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
        </tr>
    </table>

    <table class="detail-table" style="font-size: 11px; text-align: center; width: 100%;">
        <thead>
            <tr>
                <th rowspan="2" width="20mm">RFV NUMBER</th>
                <th rowspan="2" width="20mm">AMOUNT</th>
                <th rowspan="2" width="50mm">PAYEE</th>
                <th rowspan="2" width="120mm">PARTICULARS</th>
                <th colspan="2" width="50mm">ACCOUNT</th>
            </tr>
            <tr>
                <th width="25mm">Account Code</th>
                <th width="25mm"> Amount </th>
            </tr>
        </thead>

        {{--
            Each PCV is wrapped in its own single-cell row containing a NESTED table.
            Dompdf's page-break-inside:avoid is not honored on <tbody>/<tr> row-groups
            (it only checks the ancestor <table>/block chain - see
            FrameDecorator/Page.php::_page_break_allowed, "Rule B (table row)").
            Nesting is the documented workaround: rows inside a nested table can never
            be a break candidate (_in_table > 1), so Dompdf is forced to break between
            OUTER rows instead - keeping each PCV's main row + account lines atomic.
        --}}
        <tbody>
            @foreach ($body as $data)
                <tr>
                    <td colspan="6" style="padding: 0;">
                        <table style="width: 100%; font-size: 11px; text-align: center;">
                            @if (count($data->details) > 0)
                                <tr style="font-size: 11px; line-height: 1.2;">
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
                                    <td width="25mm" align="left">
                                        {{ $data->details[0]->acctcode }}
                                    </td>
                                    <td width="25mm" align="right" style="padding-right:2mm;">
                                        {{ number_format(floatval($data->details[0]->total), 2) }}
                                    </td>
                                </tr>

                                {{-- Remaining details --}}
                                @foreach ($data->details->skip(1) as $account)
                                    <tr style="font-size: 11px; line-height: 1.2;">
                                        <td colspan="4"></td>
                                        <td width="23mm" align="left">{{ $account->acctcode }}</td>
                                        <td width="23mm" align="right" style="padding-right:2mm;">
                                            {{ number_format(floatval($account->total), 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr style="font-size: 11px; line-height: 1.2;">
                                    <td width="20mm"></td>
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
                        </table>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="page-break-before: always;">
        <table style="font-size: 14px; width: 100%;">
            <tr>
                <td style="text-align: left; vertical-align: top; width: 70%;">
                    <div style="font-weight: bold; text-transform: uppercase;">
                        REPLENISHMENT OF PETTY CASH FUND (SUMMARY)
                    </div>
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
            </tr>
        </table>

        <table class="detail-table summary-table" style="font-size: 11px;">
            <thead>
                <tr style="color:#000; font-size:11px; font-weight:800; text-align:center;">
                    <td width="80" style="padding: 0 10px">ACCOUNT CODE</td>
                    <td width="200" style="padding: 0 10px">ACCOUNT NAME</td>
                    <td width="50" style="padding: 0 10px">DEBIT</td>
                    <td width="50" style="padding: 0 10px">CREDIT</td>
                </tr>
            </thead>
            <tbody>
                @php
                    $sum_debit = 0;
                    $sum_credit = 0;
                @endphp

                @foreach ($final as $item)
                    @php
                        $sum_debit += $item['debit'] ?? 0;
                        $sum_credit += $item['credit'] ?? 0;
                    @endphp

                    <tr>
                        <td width="80" style="padding: 0 10px" align="left">{{ $item['acctcode'] }}</td>
                        <td width="200" style="padding: 0 10px" align="left">{{ $item['acctname'] }}</td>
                        <td width="50" style="padding: 0 10px" align="right">
                            {{ $item['debit'] != 0 ? number_format($item['debit'], 2) : '-' }}
                        </td>
                        <td width="50" style="padding: 0 10px" align="right">
                            {{ $item['credit'] != 0 ? number_format($item['credit'], 2) : '-' }}
                        </td>
                    </tr>
                @endforeach

                <tr style="font-weight: bold;">
                    <td>&nbsp;</td>
                    <td align="right">TOTAL</td>
                    <td align="right" style="padding: 0 10px; border-top: 1px solid black;">
                        {{ $sum_debit != 0 ? number_format($sum_debit, 2) : '-' }}
                    </td>
                    <td align="right" style="padding: 0 10px; border-top: 1px solid black;">
                        {{ $sum_credit != 0 ? number_format($sum_credit, 2) : '-' }}
                    </td>
                </tr>

                <tr style="font-weight: bold;">
                    <td style="font-weight: bold;">{{ $header->type }}</td>
                    <td colspan="3">&nbsp;</td>
                </tr>
            </tbody>
        </table>

        <table style="font-size:11px; margin-top:35mm; page-break-inside: avoid;" width="100%">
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
                <td colspan="2" style="width: 25%; height: 7mm; border: none;">&nbsp;</td>
                <td colspan="2" style="width: 25%; height: 7mm; border: none;">&nbsp;</td>
                <td colspan="2" style="width: 25%; height: 7mm; border: none;">&nbsp;</td>
            </tr>

            <tr style="font-style: italic; font-size: 11px; text-align: center;">
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{ $signatories['sign1'] ?? '' }}
                </td>
                <td style="border: none;"></td>
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{ $signatories['sign2'] ?? '' }}
                </td>
                <td style="border: none;"></td>
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{ $signatories['sign3'] ?? '' }}
                </td>
                <td style="border: none;"></td>
            </tr>
        </table>
    </div>

</body>

</html>
