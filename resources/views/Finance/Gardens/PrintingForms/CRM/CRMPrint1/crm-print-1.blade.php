<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 30px 20px 20px;
        }

        header {
            position: fixed;
            top: -20px;
            left: 0px;
            right: 0px;
        }

        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .table-container {
            width: 100%;
            border-spacing: 0;
            font-size: 10px;
        }

        .table-container thead tr th {
            height: 16px;
            border: 1px solid black;
            background-color: #f2f2f2;
        }
    </style>
</head>

<body>
    @php
        $page_count = 0;
        $row_count = 0;
    @endphp
    @include('Finance.components.page-footer')
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-header')
    <table class="table-container">
        <thead>
            <tr>
                <th colspan="17" height="6" style="border: 0">
                    <hr />
                </th>
            </tr>
            <tr>
                <th rowspan='2' width='21mm'>Contract<br />Numbers</th>
                <th rowspan='2' width='21mm'>Contract<br />Date</th>
                <th colspan='7'>Beginning Balance</th>
                <th colspan='4'>Cash Receipt Journal</th>
                <th rowspan='2' width='21mm'>Adjustment <br /> Entry</th>
                <th rowspan='2' width='21mm'>Cancelled Amount</th>
                <th rowspan='2' width='21mm'>Ending Balance</th>
                <th rowspan='2' width='21mm'>Remarks</th>
            </tr>
            <tr>
                <th width='16mm'>Forward</th>
                <th width='16mm'>Recall</th>
                <th width='16mm'>Restruc</th>
                <th width='16mm'>Transfer</th>
                <th width='16mm'>Upgrd</th>
                <th width='16mm'>Downgrd</th>
                <th width='16mm'>SJ</th>
                <th width='16mm'>Cash</th>
                <th width='16mm'>FP</th>
                <th width='16mm'>DP</th>
                <th width='16mm'>Inst</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($myarray as $areaName => $contracts)
                @if (!Str::contains($areaName, ['GRAND TOTAL', 'GROUP']))
                    <tr>
                        <td colspan="17" height="12"><u><b>{{ $areaName }}</b></u></td>
                    </tr>
                @endif
                @foreach ($contracts as $contact => $data)
                    @if (Str::contains($contact, 'Contract Year'))
                        <tr>
                            <td colspan="17" height="12"><b>{{ $contact }}</b></td>
                        </tr>
                    @endif
                    @if (isset($data) && is_array($data) && isset($data['data']))
                        @foreach ($data['data'] as $info)
                            @if ($info && is_string($info['ContNumber']))
                                <tr>
                                    <td align='center'>{{ $info['ContNumber'] }}</td>
                                    <td align='center'>{{ $info['ContDate'] }}</td>
                                    <td align='right'>{{ $info['BegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['CaBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['ReBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['TrBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['UpBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['DwBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['SJ'] ?? '' }}</td>
                                    <td align='right'>{{ $info['CrjCs'] ?? '' }}</td>
                                    <td align='right'>{{ $info['CrjFp'] ?? '' }}</td>
                                    <td align='right'>{{ $info['CrjDp'] ?? '' }}</td>
                                    <td align='right'>{{ $info['CrjInst'] ?? '' }}</td>
                                    <td align='right'>{{ $info['AdjEntry'] ?? '' }}</td>
                                    <td align='right'>{{ $info['CaBalAmt'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EndBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['ContStatus'] ?? '' }}</td>
                                </tr>
                            @endif
                        @endforeach
                    @endif
                    @if (isset($data['subtotal']))
                        @php
                            $subtotal = $data['subtotal'];
                            $contYear = $subtotal['contYear'];
                            $sum = $subtotal['totals'];
                        @endphp
                        <tr>
                            <td colspan="2"></td>
                            <td colspan="15">
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" class="font-bold">SUB TOTAL ({{ $contYear }})</td>
                            <td align='right'>{{ number_format($sum['BegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['CaBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['ReBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['TrBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['UpBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['DwBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['SJ'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['CrjCs'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['CrjFp'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['CrjDp'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['CrjInst'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['AdjEntry'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['CaBalAmt'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EndBal'] ?? '0', 2) }}</td>
                            <td></td>
                        </tr>
                    @endif
                @endforeach

                @if (isset($myarray['GROUP AREA TOTAL'][$areaName]))
                    @php
                        $groupDetails = $myarray['GROUP AREA TOTAL'][$areaName];
                        $groupSum = $groupDetails['groupTotal'];
                    @endphp
                    <tr>
                        <td colspan="2"></td>
                        <td colspan="15">
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan='17'><u><b>{{ $areaName }}</b></u></td>
                    </tr>
                    <tr>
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
                @endif
            @endforeach
            @if (isset($myarray['GRAND TOTAL']))
                @php
                    $grandTotal = $myarray['GRAND TOTAL'];
                @endphp
                <tr>
                    <td colspan="2"></td>
                    <td colspan="15">
                        <hr />
                    </td>
                </tr>
                <tr>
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
                        {{ $grandTotal['SJ'] == 0 ? '0.00' : number_format($grandTotal['SJ'] ?? 0, 2, '.', ',') }}
                    </td>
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
            @endif
        </tbody>
    </table>
</body>

</html>
