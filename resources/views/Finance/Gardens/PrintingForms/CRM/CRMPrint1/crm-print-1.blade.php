<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    {{-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> --}}
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 5mm 20px 56px;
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
        $page_count = 0;
        $row_count = 0;
    @endphp
    @include('Finance.components.page-footer', ['footer_details' => $header['footer_details']])
    <table class="w-full border-spacing-none text-xs">
        @foreach ($myarray as $areaName => $contracts)
            @if ($row_count == 0 || $page_count == 0)
                @include('Finance.Gardens.PrintingForms.CRM.components.crm1-header-main')
                @php
                    $page_count++;
                @endphp
            @endif
            @if (!Str::contains($areaName, ['GRAND TOTAL', 'GROUP']))
                @php
                    $row_count++;
                    if ($row_count >= 46) {
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan="17"><u><b>{{ $areaName }}</b></u></td>
                </tr>
            @endif

            @foreach ($contracts as $contractYear => $contractData)
                @if ($row_count == 0 || $page_count == 0)
                       @include('Finance.Gardens.PrintingForms.CRM.components.crm1-header-main')
                    @php
                        $page_count++;
                    @endphp
                @endif
                @if (Str::contains($contractYear, 'Contract Year'))
                    <tr>
                        <td colspan='17'><b>{{ $contractYear }}</b></td>
                    </tr>
                    @php
                        $row_count++;
                        if ($row_count >= 46) {
                            echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        }
                    @endphp
                @endif
                @if (isset($contractData) && is_array($contractData) && isset($contractData['data']))
                    @foreach ($contractData['data'] as $data)
                        @if ($row_count == 0 || $page_count == 0)
                               @include('Finance.Gardens.PrintingForms.CRM.components.crm1-header-main')
                            @php
                                $page_count++;
                            @endphp
                        @endif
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
                                @php
                                    $row_count++;
                                    if ($row_count >= 46) {
                                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                                        $row_count = 0;
                                    }
                                @endphp
                            @endif
                        @endif
                    @endforeach
                @endif

                @if (isset($contractData['subtotal']))
                    @php
                        $subtotal = $contractData['subtotal'];
                        $contYear = $subtotal['contYear'];
                        $sum = $subtotal['totals'];
                        $row_count++;
                        if ($row_count >= 46) {
                            echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        }
                    @endphp
                    <tr style="height: 2px;"></tr>
                    @php
                        $row_count++;
                        if ($row_count >= 46) {
                            echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        }
                    @endphp
                    <tr>
                        <td colspan="2"></td>
                        <td colspan="15" style="border-top: 2px solid black;"></td>
                    </tr>
                    @php
                        $row_count++;
                        if ($row_count >= 46) {
                            echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        }
                    @endphp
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
                    @php
                        $row_count++;
                        if ($row_count >= 46) {
                            echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                            $row_count = 0;
                        }
                    @endphp
                    <tr style="height: 1px;"></tr>
                @endif
            @endforeach
            @if (isset($myarray['GROUP AREA TOTAL'][$areaName]))
                @php
                    $groupDetails = $myarray['GROUP AREA TOTAL'][$areaName];
                    $groupSum = $groupDetails['groupTotal'];
                    $row_count++;
                    if ($row_count >= 46) {
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr style="height: 2px;"></tr>

                @php
                    $row_count++;
                    if ($row_count >= 46) {
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan="2"></td>
                    <td colspan="15" style="border-top: 2px solid black;"></td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 46) {
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr>
                    <td colspan='17'><u><b>{{ $areaName }}</b></u></td>
                </tr>
                @php
                    $row_count++;
                    if ($row_count >= 46) {
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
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
                @php
                    $row_count++;
                    if ($row_count >= 46) {
                        echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                        $row_count = 0;
                    }
                @endphp
                <tr style="height: 1px;"></tr>
            @endif
        @endforeach
        @if (isset($myarray['GRAND TOTAL']))
            @php
                $grandTotal = $myarray['GRAND TOTAL'];
            @endphp

            @php
                $row_count++;
                if ($row_count >= 46) {
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                }
            @endphp
            <tr style="height: 2px;"></tr>

            @php
                $row_count++;
                if ($row_count >= 46) {
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                }
            @endphp
            <tr>
                <td colspan="2"></td>
                <td colspan="15" style="border-top: 2px solid black;"></td>
            </tr>
            @php
                $row_count++;
                if ($row_count >= 46) {
                    echo '<tr><td colspan="17"><div class="page_break"></div></td></tr>';
                    $row_count = 0;
                }
            @endphp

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
</body>

</html>
