<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>UNREALIZED GROSS PROFIT ANALYSIS</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
            font-family: Helvetica;
        }

        header {
            position: fixed;
            top: -15mm;
            width: 100%;
        }

        footer {
            position: fixed;
            bottom: -15mm;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $footer])
    @include('Finance.Gardens.PrintingForms.FinancialStatement.UGP.components.ugp-header-main')
    <page>

        @php
            // initialize
            $totalCtr = 0;

            $rowcounter1 = 0;
        @endphp

        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; color:#222;">
            @foreach ($Rows as $RowKeys => $RowData)
                        @php
                            $totalRows = count($RowData);
                            $rowcounter = 0;

                        @endphp

                        <tr>
                            <td colspan="7" style="font-size:11px; border-bottom:1px dashed #222;">
                                <b><i>{{ $RowKeys }}</i></b>
                            </td>
                        </tr>

                        @foreach ($RowData as $DataKey => $DataValue)
                                @php
                                    $rowcounter++;
                                    $rowcounter1++;

                                @endphp
                                @if ($rowcounter1 >= 30)
                                    <tr>
                                        <td colspan="7">
                                            <div style="page-break-after: always;"></div>
                                        </td>
                                    </tr>
                                    @php
                                        $rowcounter = 0;
                                        $rowcounter1 = 0;
                                    @endphp
                                @endif
                                <tr>

                                    <td width='80mm'>{{ $DataValue['AREA'] }}</td>
                                    <td width='25mm' align="center">{{ $DataValue['YEAR'] }}</td>
                                    <td width='30mm' align="right">{{ $DataValue['CRM'] }}</td>
                                    <td width='30mm' align="right">{{ $DataValue['PCF'] }}</td>
                                    <td width='30mm' align="right">{{ $DataValue['NETOFPCF'] }}</td>
                                    <td width='30mm' align="right">{{ $DataValue['GPR'] }}</td>
                                    <td width='40mm' align="right">{{ $DataValue['UGP'] }}</td>
                                </tr>

                                @if ($totalRows == $rowcounter)
                                    @php
                                        $rowcounter++;
                                    @endphp
                                    <tr>
                                        @php
                                            $rowcounter1++;
                                        @endphp
                                        <td colspan="2"></td>
                                        <td colspan="5">
                                            <hr />
                                        </td>
                                    </tr>
                                    @if ($rowcounter1 >= 30)
                                        <tr>
                                            <td colspan="7">
                                                <div style="page-break-after: always; "></div>
                                            </td>
                                        </tr>

                                        @php
                                            $rowcounter = 0;
                                            $rowcounter1 = 0;
                                        @endphp
                                    @endif
                                    <tr>
                                        @php
                                            $rowcounter1++;
                                        @endphp
                                        <td align="right" colspan="2"><b><i>SUB TOTAL</i></b></td>
                                        <td width='30mm' align="right">{{ $Totals[$RowKeys]['CRM'] }} </td>
                                        <td width='30mm' align="right"> {{ $Totals[$RowKeys]['PCF'] }}</td>
                                        <td width='30mm' align="right">{{ $Totals[$RowKeys]['NETOFPCF'] }}</td>
                                        <td width='30mm'><span></span></td>
                                        <td width='40mm' align="right">{{ $Totals[$RowKeys]['UGP'] }}</td>
                                    </tr>
                                @endif
                                @if ($rowcounter1 >= 30)
                                    <tr>
                                        <td colspan="7">
                                            <div style="page-break-after: always; "></div>
                                        </td>
                                    </tr>

                                    @php
                                        $rowcounter = 0;
                                        $rowcounter1 = 0;
                                    @endphp
                                @endif
                        @endforeach {{-- End of RowData --}}
                        @php
                            $rowcounter1++;
                        @endphp
                        @if ($rowcounter1 >= 30)
                                <tr>
                                    <td colspan="7">
                                        <div style="page-break-after: always; "></div>
                                    </td>
                                </tr>

                                @php
                                    $rowcounter = 0;
                                    $rowcounter1 = 0;
                                @endphp
                        @endif
            @endforeach{{-- End of RowKey --}}
            @php
                $rowcounter1 += 2;
            @endphp
            @if ($rowcounter1 >= 30)
                        <tr>
                            <td colspan="7">
                                <div style="page-break-after: always; "></div>
                            </td>
                        </tr>

                        @php
                            $rowcounter = 0;
                            $rowcounter1 = 0;
                        @endphp
            @endif
            <tr>
                <td colspan="2"></td>
                <td colspan="5">
                    <hr />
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

    </page>
</body>

</html>