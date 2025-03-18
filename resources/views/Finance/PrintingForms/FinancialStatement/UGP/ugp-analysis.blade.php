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

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Finance.PrintingForms.FinancialStatement.UGP.components.ugp-header-main', [
            'header' => $header,
        ])

        @php
            // initialize
            $totalCtr = 0;
            $temp_row  = "";
        @endphp

        <table style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:19mm; color:#222;">
            @foreach ($Rows as $RowKeys => $RowData)
                @php
                    $totalRows = count($RowData);
                    $rowcounter = 0;
                    $rowcounter1 = 0;
                @endphp

                <tr>
                    <td colspan="7" style="font-size:12px; border-bottom:1px dashed #222;">
                        <b><i>{{ $RowKeys }}</i></b>
                    </td>
                </tr>

                @foreach ($RowData as $DataKey => $DataValue)
                    @php
                        $rowcounter++;
                        $rowcounter1++;
                        $temp_row = $RowKeys;
                    @endphp

                    <tr>
                        <td width='80mm'>{{ $DataValue['AREA'] }}</td>
                        <td width='25mm' align="center">{{ $DataValue['YEAR'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['CRM'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['PCF'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['NETOFPCF'] }}</td>
                        <td width='30mm' align="right">{{ $DataValue['GPR'] }}</td>
                        <td width='40mm' align="right">{{ $DataValue['UGP'] }}</td>
                    </tr>

                    @if ($rowcounter > 23)
                        @include(
                            'Finance.PrintingForms.FinancialStatement.UGP.components.ugp-header-page-cut',
                            ['header' => $header]
                        )
                        cut
                        @php $rowcounter = 0 @endphp
                    @endif

                    @if ($totalRows == $rowcounter1 )
                        @php
                            $rowcounter++;
                        @endphp
                        <tr>
                            <td colspan="2"></td>
                            <td colspan="5">
                                <hr />
                            </td>
                        </tr>
                        <tr>
                            <td align="right" colspan="2"><b><i>SUB TOTAL</i></b></td>
                            <td width='30mm' align="right">{{ $Totals[$RowKeys]['CRM'] }}</td>
                            <td width='30mm' align="right"> {{ $Totals[$RowKeys]['PCF'] }}</td>
                            <td width='30mm'align="right">{{ $Totals[$RowKeys]['NETOFPCF'] }}</td>
                            <td width='30mm'><span></span></td>
                            <td width='40mm' align="right">{{ $Totals[$RowKeys]['UGP'] }}</td>
                        </tr>
                    @endif
                @endforeach {{-- End of RowData --}}
            @endforeach{{-- End of RowKey --}}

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
        <footer>
        <table style="width:100%; border-top: solid 1px #000;">
            <tr>
                <td style="text-align: left; width: 80%; font-size:9px;">
                    <b>
                        Finance v2 | Run Date:
                        <?php echo date('j-F Y h:i a'); ?>
                    </b>
                </td>
                <td style="text-align: right; width: 20%; font-size:9px;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>
    </page>
</body>

</html>
