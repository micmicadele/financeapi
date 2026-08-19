<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>UNREALIZED GROSS PROFIT ANALYSIS
</title>

<head>
    <x-page-css />
    <style>
        @page {
            margin: 5mm 25px 70px;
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
        $row_count = 0;
    @endphp

    @include('Finance.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.FinancialStatement.UGP.components.ugp-header-main')
    <table class="w-full text-sm border-spacing-none">
        @foreach ($Rows as $RowKeys => $RowData)
                <tr>
                    <td colspan="7" style="font-size:11px; border-bottom:1px dashed #222;">
                        <b><i>{{ $RowKeys }}</i></b>
                    </td>
                </tr>
                @php
                    $totalCountRows = count($RowData);
                @endphp
                @foreach ($RowData as $DataKey => $DataValue)
                    @php
                        ++$row_count;
                    @endphp
                        <tr>
                        <td width='80mm'>{{ $DataValue['AREA'] }}</td>
                        <td width='25mm' align="center">{{ $DataValue['YEAR']  }}</td>
                        <td width='30mm' align="right">{{ $DataValue['CRM'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['PCF'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['NETOFPCF'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['GPR'] }}</td>
                        <td width='40mm' align="right">{{ $DataValue['UGP'] }}</td>
                    </tr>

                @endforeach
                @if ($row_count == $totalCountRows)
                @php
                    $row_count = 0;
                @endphp
                 <tr>

                            <td colspan="2"></td>
                            <td colspan="5">
                                <hr />
                            </td>
                        </tr>

                    <tr>

                            <td align="right" colspan="2"><b><i>SUB TOTAL</i></b></td>
                            <td width='30mm' align="right">{{ $Totals[$RowKeys]['CRM'] }} </td>
                            <td width='30mm' align="right"> {{ $Totals[$RowKeys]['PCF'] }}</td>
                            <td width='30mm' align="right">{{ $Totals[$RowKeys]['NETOFPCF'] }}</td>
                            <td width='30mm'><span></span></td>
                            <td width='40mm' align="right">{{ $Totals[$RowKeys]['UGP'] }}</td>
                        </tr>
                        <tr>

                            <td colspan="2"></td>
                            <td colspan="5">
                                <hr />
                            </td>
                        </tr>
                         <tr>

                            <td colspan="2"></td>
                            <td colspan="5">

                            </td>
                        </tr>
                @endif
        @endforeach
          <tr>
                <td colspan="2"></td>
                <td colspan="5">

                </td>
            </tr>
            <tr>
                <td align="right" colspan="2"><b><i>GRAND TOTAL</i></b></td>
                <td align="right">{{ isset($Totals['GrandTotal']['gTotal']) ? $Totals['GrandTotal']['gTotal'] : 0 }}
                </td>
                <td><span></span></td>
                <td><span></span></td>
                <td><span></span></td>
                <td align="right">{{ isset($Totals['GrandTotal']['gtugp']) ? $Totals['GrandTotal']['gtugp'] : 0 }}
                </td>
            </tr>

    </table>
</body>

</html>
