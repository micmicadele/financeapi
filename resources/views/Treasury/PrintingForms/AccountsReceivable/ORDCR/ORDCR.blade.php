<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>DCR</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }


        th {
            border-collapse: collapse;
            font-size: 13px;
            text-align: center;
        }

        td {
            font-size: 11px;
        }
    </style>
</head>


<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        <div style="position:absolute; width:340mm; height:7mm; left:0mm; top:0mm;">

            @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.ordcr-header')


            <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
                <tr>
                    <th rowspan="2" style="width: 8%; border: 1px solid #000000;">DATE</th>
                    <th rowspan="2" style="width: 10%; border: 1px solid #000000;">
                        {{ $head['BrLoc'] == 'All Branches' ? 'BRANCH' : 'CONTRACT NUMBER' }}
                    </th>
                    <th rowspan="2" style="width: 15%; border: 1px solid #000000;">BUYER / CUSTOMER</th>
                    <th rowspan="2" style="width: 6%; border: 1px solid #000000;">O.R NUMBER</th>
                    <th rowspan="2" style="width: 6%; border: 1px solid #000000;">CHECK NUMBER</th>
                    <th rowspan="2" style="width: 6%; border: 1px solid #000000;">CASH IN BANK</th>
                    <th rowspan="2" style="width: 6%; border: 1px solid #000000;">FULL PAYMENT</th>
                    <th rowspan="2" style="width: 8%; border: 1px solid #000000;">INSTALLMENT</th>
                    <th rowspan="2" style="width: 8%; border: 1px solid #000000;">DOWNPAYMENT</th>
                    <th rowspan="2" style="width: 6%; border: 1px solid #000000;">EVAT</th>
                    <th colspan="3" style="width: 20%; border: 1px solid #000000;">S U N D R I E S</th>
                </tr>
                <tr>
                    <th style="width: 8%; border: 1px solid #000000;">ACCT. CODE</th>
                    <th style="width: 6%; border: 1px solid #000000;">DEBIT</th>
                    <th style="width: 6%; border: 1px solid #000000;">CREDIT</th>
                </tr>

                @if (count($body) > 0)

                    @php
                        $pageCounter = 0;
                        $totalCIB = 0;
                        $totalFP = 0;
                        $totalINS = 0;
                        $totalDP = 0;
                        $totalEVAT = 0;
                        $totalDebit = 0;
                        $totalCredit = 0;

                        //
                        $totalChkAmount = 0;
                        $totalAmount = 0;
                    @endphp

                    @foreach ($body as $or)
                        {{-- First row with main info + first sundry --}}
                        @php
                            $pageCounter += max(1, ceil(strlen($or['Payee']) / 27));
                            $totalCIB += $or['CIB'];
                            $totalFP += $or['FP'];
                            $totalINS += $or['INS'];
                            $totalDP += $or['DP'];
                            $totalEVAT += $or['EVAT'];

                            $totalChkAmount += $or['CheckAmount'];
                            $totalAmount += $or['Amount'];
                        @endphp

                        @if ($pageCounter >= 35)
                            @php
                                $pageCounter = 0;
                            @endphp
                            @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.pagebreaker')
                        @endif
                        <tr>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:center;">
                                {{ $or['OrDate'] }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:center;">
                                {{ $head['BrLoc'] == 'All Branches' ? $or['BrLoc'] : $or['RefNumber'] }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:left;">
                                {{ $or['Payee'] }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:center;">
                                {{ $or['OrNumber'] }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:center;">
                                {{ $or['CheckNumber'] }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:right;">
                                {{ $or['CIB'] > 0 ? number_format($or['CIB'], 2) : '' }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:right;">
                                {{ $or['FP'] > 0 ? number_format($or['FP'], 2) : '' }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:right;">
                                {{ $or['INS'] > 0 ? number_format($or['INS'], 2) : '' }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:right;">
                                {{ $or['DP'] > 0 ? number_format($or['DP'], 2) : '' }}</td>
                            <td rowspan="{{ max(count($or['Details']), 1) }}" style="text-align:right;">
                                {{ $or['EVAT'] > 0 ? number_format($or['EVAT'], 2) : '' }}</td>

                            @if (count($or['Details']) > 0)
                                @php

                                    $totalDebit += $or['Details'][0]['Debit'];
                                    $totalCredit += $or['Details'][0]['Credit'];

                                @endphp
                                <td style="text-align:left; margin-left: 1px;">{{ $or['Details'][0]['GLCode'] }}</td>
                                <td style="text-align:right;">
                                    {{ $or['Details'][0]['Debit'] > 0 ? number_format($or['Details'][0]['Debit'], 2) : '' }}
                                </td>
                                <td style="text-align:right;">
                                    {{ $or['Details'][0]['Credit'] > 0 ? number_format($or['Details'][0]['Credit'], 2) : '' }}
                                </td>
                            @else
                                <td colspan="3">&nbsp;</td>
                            @endif
                        </tr>

                        @if (count($or['Details']) > 1)
                            @foreach (array_slice($or['Details'], 1) as $sundry)
                                @php
                                    $pageCounter++;
                                    $totalDebit += $sundry['Debit'];
                                    $totalCredit += $sundry['Credit'];

                                @endphp
                                @if ($pageCounter >= 35)
                                    @php
                                        $pageCounter = 0;
                                    @endphp
                                    @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.pagebreaker')
                                @endif

                                <tr>
                                    <td style="text-align:left; padding: 2px 4px; line-height: 1.1;">
                                        {{ $sundry['GLCode'] }}
                                    </td>
                                    <td style="text-align:right; padding: 2px 4px; line-height: 1.1;">
                                        {{ $sundry['Debit'] > 0 ? number_format($sundry['Debit'], 2) : '' }}
                                    </td>
                                    <td style="text-align:right; padding: 2px 4px; line-height: 1.1;">
                                        {{ $sundry['Credit'] > 0 ? number_format($sundry['Credit'], 2) : '' }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach

                    {{-- GRAND TOTAL OF ALL NUMERIC COLUMNS  --}}
                    @php
                        $pageCounter += 1;
                    @endphp

                    @if ($pageCounter >= 35)
                        @php
                            $pageCounter = 0;
                        @endphp
                        @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.pagebreaker')
                    @endif

                    <tr>
                        <td colspan="13" style="border-bottom: 1px solid #000; padding: 5px;"></td>
                    </tr>
                    <tr>
                        <td colspan="5" style="text-align: center; font-weight: bold;">G R A N D T O T A L </td>
                        <td style="text-align: right; ">
                            {{ $totalCIB == 0 ? '-' : number_format($totalCIB, 2) }}</td>
                        <td style="text-align: right; ">
                            {{ $totalFP == 0 ? '-' : number_format($totalFP, 2) }}</td>
                        <td style="text-align: right; ">
                            {{ $totalINS == 0 ? '-' : number_format($totalINS, 2) }}</td>
                        <td style="text-align: right; ">
                            {{ $totalDP == 0 ? '-' : number_format($totalDP, 2) }}</td>
                        <td style="text-align: right; ">
                            {{ $totalEVAT == 0 ? '-' : number_format($totalEVAT, 2) }}</td>
                        <td>&nbsp;</td>
                        <td style="text-align: right; ">
                            {{ $totalDebit == 0 ? '-' : number_format($totalDebit, 2) }}</td>
                        <td style="text-align: right; ">
                            {{ $totalCredit == 0 ? '-' : number_format($totalCredit, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="13" style="border-top: 1px solid #000; padding: 5px;"></td>
                    </tr>
                @else
                    <tr>
                        <td colspan="13" style="font-size:20px; text-align: center; font-weight: bold;">No records
                            found.</td>
                    </tr>

                @endif
            </table>


            @if (count($body) > 0)
                @php
                    $pageCounter += 3;
                @endphp
                @if ($pageCounter >= 35)
                    @php
                        $pageCounter = 0;
                    @endphp
        </div>
        <div style="page-break-after: always;"></div>
        @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.ordcr-header')
        @endif
        <div
            style="width:60mm; height:7mm; left:0mm; top:0mm; margin-top: 5px; text-align: center; margin-bottom: 10px;">
            <span style="text-decoration: underline; font-size:12px; font-weight:bold;">SUMMARY OF
                DEPOSITORY</span>
        </div>
        <div style="width:210mm; height:7mm; left:0mm; top:0mm;">
            <table style="width:100%;">
                <tr style="border-top: 1px solid #000; border-bottom: 1px solid #000;">
                    <th style="text-align: left;">
                        CODE
                    </th>
                    <th style="text-align: left;">
                        DESCRIPTION
                    </th>
                    <th style="text-align: right;">
                        DEBIT
                    </th>
                    <th style="text-align: right;">
                        CREDIT
                    </th>
                </tr>

                @php
                    $pageCounter += 3;
                    $debitTotal = 0;
                    $creditTotal = 0;
                @endphp

                @foreach ($final_codes as $code)
                    @php
                        $pageCounter++;
                        $debitTotal += $code['Debit'];
                        $creditTotal += $code['Credit'];
                    @endphp

                    @if ($pageCounter >= 35)
                        @php
                            $pageCounter = 0;
                        @endphp

                        <tr>
                            <td colspan="4">
                                <div style="page-break-after: always;"></div>
                            </td>
                        </tr>
            </table>
        </div>

        @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.ordcr-header')
        <div style="width:210mm; height:7mm; left:0mm; top:0mm; margin-top: 5px;">
            <table style="width:100%;">
                <tr style="border-top: 1px solid #000; border-bottom: 1px solid #000;">
                    <th style="text-align: left;">
                        CODE
                    </th>
                    <th style="text-align: left;">
                        DESCRIPTION
                    </th>
                    <th style="text-align: right;">
                        DEBIT
                    </th>
                    <th style="text-align: right;">
                        CREDIT
                    </th>
                </tr>
                @endif
                <tr>
                    <td style="text-align: left; padding: 2px 4px; line-height: 1.1;">
                        {{ $code['GLCode'] }}
                    </td>
                    <td style="text-align: left; padding: 2px 4px; line-height: 1.1;">
                        {{ $code['GLName'] }}
                    </td>
                    <td style="text-align: right; padding: 2px 4px; line-height: 1.1;">
                        {{ $code['Debit'] == 0 ? '-' : number_format($code['Debit'], 2) }}
                    </td>
                    <td style="text-align: right; padding: 2px 4px; line-height: 1.1;">
                        {{ $code['Credit'] == 0 ? '-' : number_format($code['Credit'], 2) }}
                    </td>
                </tr>
                @endforeach

                @php
                    $pageCounter++;
                @endphp
                @if ($pageCounter >= 35)
                    @php
                        $pageCounter = 0;
                    @endphp

                    <tr>
                        <td colspan="4">
                            <div style="page-break-after: always;"></div>
                        </td>
                    </tr>
            </table>
        </div>

        @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.ordcr-header')
        <div style="width:210mm; height:7mm; left:0mm; top:0mm;">
            <table style="width:100%;">
                @endif
                <tr style="border-top: 1px solid #000;">
                    <td colspan="2" style="text-align: right; font-weight: bold; padding: 2px 4px;">
                        TOTAL
                    </td>

                    <td style="text-align: right; padding: 2px 4px; line-height: 1.1;">
                        {{ $debitTotal == 0 ? '-' : number_format($debitTotal, 2) }}
                    </td>
                    <td style="text-align: right; padding: 2px 4px; line-height: 1.1;">
                        {{ $creditTotal == 0 ? '-' : number_format($creditTotal, 2) }}
                    </td>
                </tr>

            </table>

            @php
                $pageCounter += 3;
            @endphp
            @if ($pageCounter >= 35)
                @php
                    $pageCounter = 0;
                @endphp

                <div style="page-break-after: always;"></div>
                @include('Treasury.PrintingForms.AccountsReceivable.ORDCR.components.ordcr-header')
            @endif

            <div
                style="width:40mm; height:7mm; left:0mm; top:0mm; margin-top: 5px; text-align: center; margin-bottom: 10px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="text-align: left; width:40%;">CASH</td>
                        <td style="text-align: left; width:1%;">:</td>
                        <td style="text-align: right; width:59%;">
                            {{ $totalAmount == 0 ? '-' : number_format($totalAmount, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="text-align: left; width:40%;">CHECK</td>
                        <td style="text-align: left; width:1%;">:</td>
                        <td style="text-align: right; width:59%;">
                            {{ $totalChkAmount == 0 ? '-' : number_format($totalChkAmount, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="text-align: left; width:40%;">TOTAL</td>
                        <td style="text-align: left; width:1%;">:</td>
                        <td style="text-align: right; width:59%;">
                            {{ $totalAmount + $totalChkAmount == 0 ? '-' : number_format($totalAmount + $totalChkAmount, 2) }}
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        @endif
        </div>
    </page>
</body>

</html>
