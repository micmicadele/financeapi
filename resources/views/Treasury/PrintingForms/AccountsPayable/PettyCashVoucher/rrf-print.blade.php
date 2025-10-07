<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>RRF</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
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

@php
    $counter = 0;
    $total_debit = 0;
    $total_credit = 0;
    $logo = 'eg.png';

    if (trim($header['branch_details']->company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($header['branch_details']->company) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($header['branch_details']->company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($header['branch_details']->company) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($header['branch_details']->company) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }
@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.components.rrf-header', [
            'header' => $header,
        ])

        <table
            style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:30mm; border-collapse: collapse;">
            <style>
                .cell-padding {
                    padding-left: 6px;
                    padding-right: 6px;
                }
            </style>

            @foreach ($body as $item)
                <tr>
                    <td width="43" class="cell-padding" style="text-align:center;">{{ $item['pcvnum'] }}</td>
                    <td width="63" class="cell-padding" style="text-align:right;">
                        {{ number_format($item['pcvamt'], 2) }}</td>
                    <td width="132" class="cell-padding" style="text-align:left;">{{ $item['payee'] }}</td>
                    <td width="212" class="cell-padding" style="text-align:left;">{{ $item['particular'] }}</td>
                    <td width="102" class="cell-padding" style="text-align:left;">
                        @foreach ($item['acctcode'] as $acctcode)
                            {{ $acctcode }}<br>
                            @php
                                $counter++;
                            @endphp
                        @endforeach
                    </td>
                    <td width="60" class="cell-padding" style="text-align:right;">
                        @foreach ($item['debit'] as $debit)
                            {{ number_format($debit, 2) }}<br>
                            @php
                                $total_debit += $debit;
                            @endphp
                        @endforeach
                    </td>
                    <td width="60" class="cell-padding" style="text-align:right;">
                        @foreach ($item['credit'] as $credit)
                            {{ number_format($credit, 2) }}<br>
                            @php
                                $total_credit += $credit;
                            @endphp
                        @endforeach
                    </td>
                </tr>
                <tr>
                    @php
                        $counter++;
                    @endphp
                    <td colspan="4" style="text-align:right;"></td>
                    <td style="background-color: #eee;"><b> TOTAL</b></td>
                    <td style="text-align:right;background-color: #eee;" width="70" class="cell-padding">
                        <b>{{ number_format($total_debit, 2) }}</b>
                    </td>
                    <td style="text-align:right;background-color: #eee;" width="70" class="cell-padding">
                        <b>{{ number_format($total_credit, 2) }}</b>
                    </td>
                </tr>

                @if ($counter > 25)
                    @php
                        $counter = 0;
                    @endphp

                    @include('Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.components.rrf-cut', [
                        'header' => $header,
                    ])
                @endif
            @endforeach
        </table>

        @include('Finance.components.page-footer', ['footer_details' => (array) $header])

        <div style="page-break-after: always;"></div>

        <!-- Define header and footer blocks before your content -->
        <header>
            <table style="font-size:12px; text-align:center; width: 100%;">
                <tr>
                    <td colspan="6">
                        <table style="font-size: 14px; width: 100%;">
                            <td style="text-align: left; vertical-align: top; width: 70%;">
                                <div style="font-weight: bold; text-transform: uppercase;">
                                    REPLENISHMENT OF PETTY CASH FUND
                                </div>
                                <img src="{{ $logo }}" width="60" height="60" />
                                <div style="text-transform: uppercase;">
                                    <b>{{ trim($header['branch_details']->BrLoc) }}</b><br />
                                    {{ trim($header['branch_details']->BrAddress) }}
                                </div>
                            </td>
                            <td style="text-align: center; vertical-align: bottom; width: 30%;">
                                <div>
                                    <b> NO. {{ $header['rrfnum'] }}</b>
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

            @foreach ($summary as $item)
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

                    @include(
                        'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.components.rrf-sum-cut',
                        ['header' => $header]
                    )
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

        {{-- SIGNATORIES --}}
        <table style="position:relative; font-size:12px; margin-top:24mm;" width="100%">
            <tr>
                <th colspan="2" style="text-align: left; width: 25%;">
                    Prepared by :
                </th>
                <th colspan="2" style="text-align: left; width: 25%;">
                    Checked By :
                </th>
                <th colspan="2" style="text-align: left; width: 25%;">
                    Noted by :
                </th>
            </tr>

            <tr>
                <td colspan="2" style="width: 25%; height: 7mm;">
                    &nbsp;
                </td>
                <td colspan="2" style="width: 25%; height: 7mm;">
                    &nbsp;
                </td>
                <td colspan="2" style="width: 25%; height: 7mm;">
                    &nbsp;
                </td>
            </tr>

            <tr style="font-style: italic; font-size: 10px; text-align: center;">
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{ $signatories['sign1'] ?? '' }}
                    <br />
                </td>
                <td></td>
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{ $signatories['sign2'] ?? '' }}
                    <br />
                </td>
                <td></td>
                <td style="width: 23%; border-top:0.5px solid black;">
                    {{ $signatories['sign3'] ?? '' }}
                    <br />
                </td>
                <td></td>
            </tr>

        </table>


        @include('Finance.components.page-footer', ['footer_details' => (array) $header])

    </page>
</body>

</html>
