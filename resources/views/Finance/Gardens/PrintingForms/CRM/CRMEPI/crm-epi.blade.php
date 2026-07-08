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
    @include('Finance.components.page-footer')
    @include('Finance.Gardens..PrintingForms.CRM.components.crm-header')

    <table class="table-container">
        <thead>
            <tr>
                <th colspan="13" height="6" style="border: 0">
                    <hr />
                </th>
            </tr>
            <tr>
                <th rowspan='2' width='16mm'>Contract<br />Numbers</th>
                <th rowspan='2' width='16mm'>Contract<br />Date</th>
                <th colspan='3'>Beginning Balance</th>
                <th colspan='4'>Cash Receipt Journal</th>
                <th rowspan='2' width='17mm'>Adjustment <br /> Entry</th>
                <th rowspan='2' width='17mm'>Cancelled Amount</th>
                <th rowspan='2' width='17mm'>Ending Balance</th>
                <th rowspan='2' width='21mm'>Remarks</th>
            </tr>
            <tr>
                <th width='18mm'>Forward</th>
                <th width='18mm'>Recall</th>
                <th width='18mm'>SJ</th>
                <th width='18mm'>Cash</th>
                <th width='18mm'>FP</th>
                <th width='18mm'>DP</th>
                <th width='18mm'>Inst</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($myarray as $areaName => $contracts)
                @if (!Str::contains($areaName, ['GRAND TOTAL', 'GROUP']))
                    <tr>
                        <td colspan="13" height="12"><u><b>{{ $areaName }}</b></u></td>
                    </tr>
                @endif
                @foreach ($contracts as $contact => $data)
                    @if (Str::contains($contact, 'Contract Year'))
                        <tr>
                            <td colspan="13" height="12"><b>{{ $contact }}</b></td>
                        </tr>
                    @endif

                    @if (isset($data) && is_array($data) && isset($data['data']))
                        @foreach ($data['data'] as $info)
                            @if ($info && is_string($info['ContNumber']))
                                <tr>
                                    <td align='center'>{{ $info['ContNumber'] }}</td>
                                    <td align='center'>{{ $info['ContDate'] }}</td>
                                    <td align='right'>{{ $info['EpiBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiCaBegBal'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiSJ'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiCs'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiFp'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiDp'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiInst'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiAdj'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiCaBalAmt'] ?? '' }}</td>
                                    <td align='right'>{{ $info['EpiEndBal'] ?? '' }}</td>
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
                            <td colspan="11">
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" class="font-bold">SUB TOTAL ({{ $contYear }})</td>
                            <td align='right'>{{ number_format($sum['EpiBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiCaBegBal'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiSJ'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiCs'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiFp'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiDp'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiInst'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiAdj'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiCaBalAmt'] ?? '0', 2) }}</td>
                            <td align='right'>{{ number_format($sum['EpiEndBal'] ?? '0', 2) }}</td>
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
                        <td colspan="11">
                            <hr />
                        </td>
                    </tr>
                    <tr>
                        <td colspan='13'><u><b>{{ $areaName }}</b></u></td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-top: 10px; padding-bottom: 10px;"><b>GROUP AREA TOTAL</b></td>
                        <td align='right'>{{ number_format($groupSum['EpiBegBal'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiCaBegBal'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiSJ'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiCs'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiFp'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiDp'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiInst'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiAdj'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiCaBalAmt'] ?? '0', 2) }}</td>
                        <td align='right'>{{ number_format($groupSum['EpiEndBal'] ?? '0', 2) }}</td>
                        <td></td>
                    </tr>
                @endif
            @endforeach
            @if (isset($myarray['GRAND TOTAL']))
                @php
                    $grandTotal = $myarray['GRAND TOTAL'];
                @endphp
                <tr>
                    <td colspan="2"></td>
                    <td colspan="11">
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding-top: 10px; padding-bottom: 10px;"><b>GRAND TOTAL</b></td>
                    <td align='right'>{{ number_format($grandTotal['EpiBegBal'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiCaBegBal'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiSJ'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiCs'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiFp'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiDp'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiInst'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiAdj'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiCaBalAmt'] ?? '0', 2) }}</td>
                    <td align='right'>{{ number_format($grandTotal['EpiEndBal'] ?? '0', 2) }}</td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>

</html>
