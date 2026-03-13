<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>2307</title>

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
            text-align: center;
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position:absolute; width:260mm; height:7mm; left:0mm; top:5mm;">
            @include('Finance.components.page-footer', [
                'footer_details' => [
                    'print_name' => 'Replenishment of Revolving Fund Voucher',
                    'covered_period' => 'RFV # ' . trim($header->rrf_number),
                    'draft' => false,
                ],
            ])

            <table style="font-size:12px; text-align:center; width:100%;">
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
                            <tr>
                                <td style="text-align: left; vertical-align: top; width: 70%;">
                                    <img src="{{ $logo }}" width="250" height="60" />
                                    <div style="font-weight: bold; text-transform: uppercase;">REPLENISHMENT OF
                                        REVOLVING FUND VOUCHER</div>
                                    <div style="text-transform: uppercase;">{{ trim($header->business_name) }}</div>
                                </td>
                                <td style="text-align: center; vertical-align: bottom; width: 30%;">
                                    <div><b> NO. {{ trim($header->rrf_number) }}</b></div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <thead>
                    <tr>
                        <th width="20mm">RFV NUMBER</th>
                        <th width="20mm">AMOUNT</th>
                        <th width="50mm">PAYEE</th>
                        <th width="120mm">PARTICULARS</th>
                        @foreach ($body['Accounts'] as $account)
                            @if ($account['acctcode'] != '200 100')
                                <th width="20mm">{{ $account['acctcode'] }}</th>
                            @endif
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @php
                        $totals = [];
                        $grandTotal = 0;
                    @endphp

                    @foreach ($body['RFV'] as $rfv)
                        <tr>
                            <td>{{ $rfv['rfvnum'] }}</td>
                            <td>{{ $rfv['amount'] }}</td>
                            <td>{{ $rfv['payee'] }}</td>
                            <td style="text-align:left;">{{ $rfv['particulars'] }}</td>

                            @foreach ($body['Accounts'] as $account)
                                @if ($account['acctcode'] != '200 100')
                                    @php
                                        // check if RFV has amount for this account
                                        $value = $rfv['accounts'][$account['acctcode']] ?? '';
                                        $totals[$account['acctcode']] =
                                            ($totals[$account['acctcode']] ?? 0) + ($value ?: 0);
                                    @endphp
                                    <td>{{ $rfv['rfvnum'] }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach

                    {{-- Totals Row --}}
                    <tr style="font-weight:bold;">
                        <td colspan="1">TOTAL</td>
                        <td>{{ number_format($grandTotal, 2) }}</td>
                        <td></td>
                        <td></td>
                        @foreach ($body['Accounts'] as $account)
                            @if ($account['acctcode'] != '200 100')
                                <td>{{ number_format($totals[$account['acctcode']] ?? 0, 2) }}</td>
                            @endif
                        @endforeach
                    </tr>
                </tbody>

            </table>
        </div>
    </page>
</body>

</html>
