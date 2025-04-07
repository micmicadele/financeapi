<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    {{-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> --}}
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 120px 20px 40px;
            font-family: Helvetica;
        }

        header {
            position: fixed;
            top: -110px;
            width: 100%;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @php
        $count = 0;
    @endphp
    @include('Finance.components.page-footer', ['footer_details' => $header['footer_details']])
    <header>
        @if ($count <= 0)
            @include('Finance.Gardens.PrintingForms.CRM.components.crm1-header-main', [
                'header' => $header,
            ])
        @endif
        @include('Finance.Gardens.PrintingForms.CRM.components.crm1-table-header')
    </header>
    <table class="w-full border-spacing-none text-xs">
        @foreach ($myarray as $areaName => $contracts)
            @if (!Str::contains($areaName, ['GRAND TOTAL', 'GROUP']))
                <tr>
                    <td colspan="17"><u><b>{{ $areaName }}</b></u></td>
                </tr>
            @endif

            @foreach ($contracts as $contractYear => $contractData)
                @if (Str::contains($contractYear, 'Contract Year'))
                    <tr>
                        <td colspan='17'><b>{{ $contractYear }}</b></td>
                    </tr>
                @endif
                @if (isset($contractData) && is_array($contractData) && isset($contractData['data']))
                    @foreach ($contractData['data'] as $data)
                        @if ($data)
                            @if (is_string($data['ContNumber']))
                                <tr>
                                    <td width='23mm' align='center'>{{ $data['ContNumber'] }}</td>
                                    <td width='23mm' align='center'>{{ $data['ContDate'] }}</td>
                                    <td width='15mm' align='right'>
                                        {{ $data['BegBal'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['CaBegBal'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['ReBegBal'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['TrBegBal'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['UpBegBal'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['DwBegBal'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['SJ'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['CrjCs'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['CrjFp'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['CrjDp'] ?? '' }}
                                    </td>
                                    <td width='15mm' align='right'>
                                        {{ $data['CrjInst'] ?? '' }}
                                    </td>
                                    <td width='23mm' align='right'>
                                        {{ $data['AdjEntry'] ?? '' }}
                                    </td>
                                    <td width='23mm' align='right'>
                                        {{ $data['CaBalAmt'] ?? '' }}
                                    </td>
                                    <td width='23mm' align='right'>
                                        {{ $data['EndBal'] ?? '' }}
                                    </td>
                                    <td width='23mm' align='right'>{{ $data['ContStatus'] ?? '' }}</td>
                                </tr>
                            @endif
                        @endif
                    @endforeach
                @endif

                @if (isset($contractData['subtotal']))
                    @php
                        $subtotal = $contractData['subtotal'];
                        $contYear = $subtotal['contYear'];
                        $sum = $subtotal['totals'];
                    @endphp

                    <tr style="height: 2px;"></tr>
                    <tr>
                        <td colspan="2"></td>
                        <td colspan="15" style="border-top: 2px solid black;"></td>
                    </tr>
                    <tr style="">
                        <td colspan="2">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>SUB TOTAL<b /></td>
                        <td width='15mm' align='right' style="padding-top: 10px; padding-bottom: 10px;">
                            {{ $sum['BegBal'] == 0 ? '0.00' : number_format($sum['BegBal'], 2, '.', ',') }}
                        </td>
                        <td width='15mm' align='right'>
                            {{ $sum['CaBegBal'] == 0 ? '0.00' : number_format($sum['CaBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='15mm' align='right'>
                            {{ $sum['ReBegBal'] == 0 ? '0.00' : number_format($sum['ReBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='15mm' align='right'>
                            {{ $sum['TrBegBal'] == 0 ? '0.00' : number_format($sum['TrBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='15mm' align='right'>
                            {{ $sum['UpBegBal'] == 0 ? '0.00' : number_format($sum['UpBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='15mm' align='right'>
                            {{ $sum['DwBegBal'] == 0 ? '0.00' : number_format($sum['DwBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='15mm' align='right'>
                            {{ $sum['SJ'] == 0 ? '0.00' : number_format($sum['SJ'] ?? 0, 2, '.', ',') }}</td>
                        <td width='15mm' align='right'>
                            {{ $sum['CrjCs'] == 0 ? '0.00' : number_format($sum['CrjCs'] ?? 0, 2, '.', ',') }}</td>
                        <td width='15mm' align='right'>
                            {{ $sum['CrjFp'] == 0 ? '0.00' : number_format($sum['CrjFp'] ?? 0, 2, '.', ',') }}</td>
                        <td width='15mm' align='right'>
                            {{ $sum['CrjDp'] == 0 ? '0.00' : number_format($sum['CrjDp'] ?? 0, 2, '.', ',') }}</td>
                        <td width='15mm' align='right'>
                            {{ $sum['CrjInst'] == 0 ? '0.00' : number_format($sum['CrjInst'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='23mm' align='right'>
                            {{ $sum['AdjEntry'] == 0 ? '0.00' : number_format($sum['AdjEntry'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='23mm' align='right'>
                            {{ $sum['CaBalAmt'] == 0 ? '0.00' : number_format($sum['CaBalAmt'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='23mm' align='right'>
                            {{ $sum['EndBal'] == 0 ? '0.00' : number_format($sum['EndBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td width='23mm' align='right'>{{ $sum['ContStatus'] ?? '' }}</td>
                    </tr>
                    <tr style="height: 1px;"></tr>
                @endif
            @endforeach
            @if (isset($myarray['GROUP AREA TOTAL'][$areaName]))
                @php
                    $groupDetails = $myarray['GROUP AREA TOTAL'][$areaName];
                    $groupSum = $groupDetails['groupTotal'];
                @endphp

                <tr style="height: 2px;"></tr>

                <tr>
                    <td colspan="2"></td>
                    <td colspan="15" style="border-top: 2px solid black;"></td>
                </tr>
                <tr>
                    <td colspan='17'><u><b>{{ $areaName }}</b></u></td>
                </tr>
                <tr style="">
                    <td colspan="2" style="padding-top: 10px; padding-bottom: 10px;"><b>GROUP AREA TOTAL</b></td>
                    <td align='right' style="padding-top: 10px; padding-bottom: 10px;">
                        {{ $groupSum['BegBal'] == 0 ? '0.00' : number_format($groupSum['BegBal'], 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['CaBegBal'] == 0 ? '0.00' : number_format($groupSum['CaBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['ReBegBal'] == 0 ? '0.00' : number_format($groupSum['ReBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['TrBegBal'] == 0 ? '0.00' : number_format($groupSum['TrBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['UpBegBal'] == 0 ? '0.00' : number_format($groupSum['UpBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['DwBegBal'] == 0 ? '0.00' : number_format($groupSum['DwBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['SJ'] == 0 ? '0.00' : number_format($groupSum['SJ'] ?? 0, 2, '.', ',') }}</td>
                    <td align='right'>
                        {{ $groupSum['CrjCs'] == 0 ? '0.00' : number_format($groupSum['CrjCs'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['CrjFp'] == 0 ? '0.00' : number_format($groupSum['CrjFp'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['CrjDp'] == 0 ? '0.00' : number_format($groupSum['CrjDp'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['CrjInst'] == 0 ? '0.00' : number_format($groupSum['CrjInst'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['AdjEntry'] == 0 ? '0.00' : number_format($groupSum['AdjEntry'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['CaBalAmt'] == 0 ? '0.00' : number_format($groupSum['CaBalAmt'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $groupSum['EndBal'] == 0 ? '0.00' : number_format($groupSum['EndBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>{{ $groupSum['ContStatus'] ?? '' }}</td>
                </tr>
                <tr style="height: 1px;"></tr>
            @endif
        @endforeach
        @if (isset($myarray['GRAND TOTAL']))
            @php
                $grandTotal = $myarray['GRAND TOTAL'];
            @endphp

            <tr style="height: 2px;"></tr>

            <tr>
                <td colspan="2"></td>
                <td colspan="15" style="border-top: 2px solid black;"></td>
            </tr>

            <tr style="">
                <td colspan="2" style="padding-top: 10px; padding-bottom: 10px;"><b>GRAND TOTAL</b></td>
                <td align='right' style="padding-top: 10px; padding-bottom: 10px;">
                    {{ $grandTotal['BegBal'] == 0 ? '0.00' : number_format($grandTotal['BegBal'], 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['CaBegBal'] == 0 ? '0.00' : number_format($grandTotal['CaBegBal'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['ReBegBal'] == 0 ? '0.00' : number_format($grandTotal['ReBegBal'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['TrBegBal'] == 0 ? '0.00' : number_format($grandTotal['TrBegBal'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['UpBegBal'] == 0 ? '0.00' : number_format($grandTotal['UpBegBal'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['DwBegBal'] == 0 ? '0.00' : number_format($grandTotal['DwBegBal'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['SJ'] == 0 ? '0.00' : number_format($grandTotal['SJ'] ?? 0, 2, '.', ',') }}</td>
                <td align='right'>
                    {{ $grandTotal['CrjCs'] == 0 ? '0.00' : number_format($grandTotal['CrjCs'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['CrjFp'] == 0 ? '0.00' : number_format($grandTotal['CrjFp'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['CrjDp'] == 0 ? '0.00' : number_format($grandTotal['CrjDp'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['CrjInst'] == 0 ? '0.00' : number_format($grandTotal['CrjInst'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['AdjEntry'] == 0 ? '0.00' : number_format($grandTotal['AdjEntry'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['CaBalAmt'] == 0 ? '0.00' : number_format($grandTotal['CaBalAmt'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>
                    {{ $grandTotal['EndBal'] == 0 ? '0.00' : number_format($grandTotal['EndBal'] ?? 0, 2, '.', ',') }}
                </td>
                <td align='right'>{{ $grandTotal['ContStatus'] ?? '' }}</td>
            </tr>
            <tr style="height: 1px;"></tr>
        @endif
    </table>
    {{-- @include('Finance.components.page-footer', ['footer_details' => $header['footer_details']]) --}}
    {{-- <page backtop="15mm" backbottom="5mm" backleft="1mm" backright="1mm">
        @php
            $recordCounter = 0; // Track number of rows printed on the current page
        @endphp
        @include('Finance.components.page-footer', ['footer_details' => $header['footer_details']])

        @if ($recordCounter == 0)
            @include('Finance.Gardens.PrintingForms.CRM.components.crm1-header-main', [
                'header' => $header,
            ])
        @endif

        <table style="font-size:10px; position:relative; width:100%; height:4mm; left:0mm; top:25mm;">

            @foreach ($myarray as $areaName => $contracts)
                @if (!Str::contains($areaName, ['GRAND TOTAL', 'GROUP']))
                    <tr>
                        <td colspan="17"><u><b>{{ $areaName }}</b></u></td>
                    </tr>
                    @php $recordCounter++; @endphp
                @endif

                @foreach ($contracts as $contractYear => $contractData)
                    @if (Str::contains($contractYear, 'Contract Year'))
                        <tr>
                            <td colspan='17'><b>{{ $contractYear }}</b></td>
                        </tr>
                        @php $recordCounter += 2; @endphp
                    @endif
                    @if (isset($contractData) && is_array($contractData))
                        @if (isset($contractData['data']))
                            @php
                                $records = $contractData['data'];
                            @endphp
                            @foreach ($records as $data)
                                @if ($recordCounter >= 40)
                                    @php
                                        $recordCounter = 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div style="page-break-before: always;"></div>
                                        </td>
                                    </tr>
                                    @include('Finance.Gardens.PrintingForms.CRM.components.crm1-header-page-cut', [
                                        'header' => $header,
                                    ])
                                @endif

                                @if (isset($data))
                                    <tr>
                                        <td width=23mm align='center'>{{ $data['ContNumber'] }}
                                        </td>
                                        <td width=23mm align='center'>{{ $data['ContDate'] }}</td>
                                        <td align='right'>
                                            {{ $data['BegBal'] !== '' && $data['BegBal'] != 0 ? number_format((float) $data['BegBal'], 2, '.', ',') : $data['BegBal'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['CaBegBal'] !== '' && $data['CaBegBal'] != 0 ? number_format((float) $data['CaBegBal'], 2, '.', ',') : $data['CaBegBal'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['ReBegBal'] !== '' && $data['ReBegBal'] != 0 ? number_format((float) $data['ReBegBal'], 2, '.', ',') : $data['ReBegBal'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['TrBegBal'] !== '' && $data['TrBegBal'] != 0 ? number_format((float) $data['TrBegBal'], 2, '.', ',') : $data['TrBegBal'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['UpBegBal'] !== '' && $data['UpBegBal'] != 0 ? number_format((float) $data['UpBegBal'], 2, '.', ',') : $data['UpBegBal'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['DwBegBal'] !== '' && $data['DwBegBal'] != 0 ? number_format((float) $data['DwBegBal'], 2, '.', ',') : $data['DwBegBal'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['SJ'] !== '' && $data['SJ'] != 0 ? number_format((float) $data['SJ'], 2, '.', ',') : $data['SJ'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['CrjCs'] !== '' && $data['CrjCs'] != 0 ? number_format((float) $data['CrjCs'], 2, '.', ',') : $data['CrjCs'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['CrjFp'] !== '' && $data['CrjFp'] != 0 ? number_format((float) $data['CrjFp'], 2, '.', ',') : $data['CrjFp'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['CrjDp'] !== '' && $data['CrjDp'] != 0 ? number_format((float) $data['CrjDp'], 2, '.', ',') : $data['CrjDp'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['CrjInst'] !== '' && $data['CrjInst'] != 0 ? number_format((float) $data['CrjInst'], 2, '.', ',') : $data['CrjInst'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['AdjEntry'] !== '' && $data['AdjEntry'] != 0 ? number_format((float) $data['AdjEntry'], 2, '.', ',') : $data['AdjEntry'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['CaBalAmt'] !== '' && $data['CaBalAmt'] != 0 ? number_format((float) $data['CaBalAmt'], 2, '.', ',') : $data['CaBalAmt'] }}
                                        </td>
                                        <td align='right'>
                                            {{ $data['EndBal'] !== '' && $data['EndBal'] != 0 ? number_format((float) $data['EndBal'], 2, '.', ',') : $data['EndBal'] }}
                                        </td>

                                        <td align='right'>{{ $data['ContStatus'] ?? '' }}</td>
                                    </tr>
                                    @php $recordCounter++; @endphp
                                @endif
                            @endforeach
                        @endif
                    @endif

                    @if (isset($contractData['subtotal']))
                        @php
                            $subtotal = $contractData['subtotal'];
                            $contYear = $subtotal['contYear'];
                            $sum = $subtotal['totals'];
                        @endphp

                        <tr style="height: 2px;"></tr>
                        @php $recordCounter ++; @endphp
                        <tr>
                            <td colspan="2"></td>
                            <td colspan="15" style="border-top: 2px solid black;"></td>
                        </tr>
                        @php $recordCounter ++; @endphp
                        <tr style="">
                            <td colspan="2">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>SUB TOTAL<b /></td>
                            <td align='right' style="padding-top: 10px; padding-bottom: 10px;">
                                {{ $sum['BegBal'] == 0 ? '0.00' : number_format($sum['BegBal'], 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['CaBegBal'] == 0 ? '0.00' : number_format($sum['CaBegBal'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['ReBegBal'] == 0 ? '0.00' : number_format($sum['ReBegBal'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['TrBegBal'] == 0 ? '0.00' : number_format($sum['TrBegBal'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['UpBegBal'] == 0 ? '0.00' : number_format($sum['UpBegBal'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['DwBegBal'] == 0 ? '0.00' : number_format($sum['DwBegBal'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['SJ'] == 0 ? '0.00' : number_format($sum['SJ'] ?? 0, 2, '.', ',') }}</td>
                            <td align='right'>
                                {{ $sum['CrjCs'] == 0 ? '0.00' : number_format($sum['CrjCs'] ?? 0, 2, '.', ',') }}</td>
                            <td align='right'>
                                {{ $sum['CrjFp'] == 0 ? '0.00' : number_format($sum['CrjFp'] ?? 0, 2, '.', ',') }}</td>
                            <td align='right'>
                                {{ $sum['CrjDp'] == 0 ? '0.00' : number_format($sum['CrjDp'] ?? 0, 2, '.', ',') }}</td>
                            <td align='right'>
                                {{ $sum['CrjInst'] == 0 ? '0.00' : number_format($sum['CrjInst'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['AdjEntry'] == 0 ? '0.00' : number_format($sum['AdjEntry'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['CaBalAmt'] == 0 ? '0.00' : number_format($sum['CaBalAmt'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>
                                {{ $sum['EndBal'] == 0 ? '0.00' : number_format($sum['EndBal'] ?? 0, 2, '.', ',') }}
                            </td>
                            <td align='right'>{{ $sum['ContStatus'] ?? '' }}</td>
                        </tr>
                        @php $recordCounter ++; @endphp
                        <tr style="height: 1px;"></tr>
                        @php $recordCounter ++; @endphp
                    @endif
                @endforeach

                @if (isset($myarray['GROUP AREA TOTAL'][$areaName]))
                    @php
                        $groupDetails = $myarray['GROUP AREA TOTAL'][$areaName];
                        $groupSum = $groupDetails['groupTotal'];
                    @endphp

                    <tr style="height: 2px;"></tr>

                    <tr>
                        <td colspan="2"></td>
                        <td colspan="15" style="border-top: 2px solid black;"></td>
                    </tr>
                    <tr>
                        <td colspan='17'><u><b>{{ $areaName }}</b></u></td>
                    </tr>
                    <tr style="">
                        <td colspan="2" style="padding-top: 10px; padding-bottom: 10px;"><b>GROUP AREA TOTAL</b></td>
                        <td align='right' style="padding-top: 10px; padding-bottom: 10px;">
                            {{ $groupSum['BegBal'] == 0 ? '0.00' : number_format($groupSum['BegBal'], 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['CaBegBal'] == 0 ? '0.00' : number_format($groupSum['CaBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['ReBegBal'] == 0 ? '0.00' : number_format($groupSum['ReBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['TrBegBal'] == 0 ? '0.00' : number_format($groupSum['TrBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['UpBegBal'] == 0 ? '0.00' : number_format($groupSum['UpBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['DwBegBal'] == 0 ? '0.00' : number_format($groupSum['DwBegBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['SJ'] == 0 ? '0.00' : number_format($groupSum['SJ'] ?? 0, 2, '.', ',') }}</td>
                        <td align='right'>
                            {{ $groupSum['CrjCs'] == 0 ? '0.00' : number_format($groupSum['CrjCs'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['CrjFp'] == 0 ? '0.00' : number_format($groupSum['CrjFp'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['CrjDp'] == 0 ? '0.00' : number_format($groupSum['CrjDp'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['CrjInst'] == 0 ? '0.00' : number_format($groupSum['CrjInst'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['AdjEntry'] == 0 ? '0.00' : number_format($groupSum['AdjEntry'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['CaBalAmt'] == 0 ? '0.00' : number_format($groupSum['CaBalAmt'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>
                            {{ $groupSum['EndBal'] == 0 ? '0.00' : number_format($groupSum['EndBal'] ?? 0, 2, '.', ',') }}
                        </td>
                        <td align='right'>{{ $groupSum['ContStatus'] ?? '' }}</td>
                    </tr>
                    <tr style="height: 1px;"></tr>

                    @php $recordCounter += 3; @endphp
                @endif
            @endforeach
            @if (isset($myarray['GRAND TOTAL']))
                @php
                    $grandTotal = $myarray['GRAND TOTAL'];
                @endphp

                <tr style="height: 2px;"></tr>

                <tr>
                    <td colspan="2"></td>
                    <td colspan="15" style="border-top: 2px solid black;"></td>
                </tr>

                <tr style="">
                    <td colspan="2" style="padding-top: 10px; padding-bottom: 10px;"><b>GRAND TOTAL</b></td>
                    <td align='right' style="padding-top: 10px; padding-bottom: 10px;">
                        {{ $grandTotal['BegBal'] == 0 ? '0.00' : number_format($grandTotal['BegBal'], 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['CaBegBal'] == 0 ? '0.00' : number_format($grandTotal['CaBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['ReBegBal'] == 0 ? '0.00' : number_format($grandTotal['ReBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['TrBegBal'] == 0 ? '0.00' : number_format($grandTotal['TrBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['UpBegBal'] == 0 ? '0.00' : number_format($grandTotal['UpBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['DwBegBal'] == 0 ? '0.00' : number_format($grandTotal['DwBegBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['SJ'] == 0 ? '0.00' : number_format($grandTotal['SJ'] ?? 0, 2, '.', ',') }}</td>
                    <td align='right'>
                        {{ $grandTotal['CrjCs'] == 0 ? '0.00' : number_format($grandTotal['CrjCs'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['CrjFp'] == 0 ? '0.00' : number_format($grandTotal['CrjFp'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['CrjDp'] == 0 ? '0.00' : number_format($grandTotal['CrjDp'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['CrjInst'] == 0 ? '0.00' : number_format($grandTotal['CrjInst'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['AdjEntry'] == 0 ? '0.00' : number_format($grandTotal['AdjEntry'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['CaBalAmt'] == 0 ? '0.00' : number_format($grandTotal['CaBalAmt'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>
                        {{ $grandTotal['EndBal'] == 0 ? '0.00' : number_format($grandTotal['EndBal'] ?? 0, 2, '.', ',') }}
                    </td>
                    <td align='right'>{{ $grandTotal['ContStatus'] ?? '' }}</td>
                </tr>
                <tr style="height: 1px;"></tr>
            @endif
        </table>

        @include('Finance.components.page-footer', ['footer_details' => $header['footer_details']])
    </page> --}}
</body>

</html>
