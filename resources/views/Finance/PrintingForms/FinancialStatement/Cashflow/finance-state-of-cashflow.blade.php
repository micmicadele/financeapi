<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>STATEMENT OF CASHFLOW FOR {{ $header->start_period . ' - ' . $header->end_period }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 0;
            padding: 0;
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
            left: 0px;
            right: 0px;

        }

        .signatory-footer {
            bottom: -30px;
            height: 0px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>


<body>

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @include('Finance.PrintingForms.FinancialStatement.Cashflow.component.statement-of-cashflow-header')

        <div id="table-container" style="position: relative; top:16mm; bottom:0mm; width:205mm; ">
            <table style='width:100%;'>
                @php
                    $ss = 1;
                @endphp
                @foreach ($data as $row)
                    @if ($ss == 65)
                        @php
                            $ss = 1;
                        @endphp
            </table>
        </div>
        <div style="page-break-after: always;"></div>
        @include('Finance.PrintingForms.FinancialStatement.Cashflow.component.statement-of-cashflow-header')
        <div id="table-container" style="position: relative; top:16mm; bottom:0mm; width:205mm; ">
            <table style='width:100%;'>
                @endif
                <tr>
                    <td width="25%" style="text-align:left;  font-size: 10px;">{{ $ss }}</td>
                    <td width="12.5%" style="text-align:left;  font-size: 10px;">{{ $row['acctgrp'] }}</td>
                    <td width="12.5%" style="text-align:right; font-size: 10px;">{{ number_format($row['dv'], 2) }}
                    </td>
                    <td width="12.5%" style="text-align:right; font-size: 10px; ">
                        {{ number_format($row['crj'], 2) }}</td>
                    <td width="12.5%" style="text-align:right; font-size: 10px;">
                        {{ number_format($row['crb'], 2) }}</td>
                    <td width="12.5%" style="text-align:right; font-size: 10px;">
                        {{ number_format($row['jv'], 2) }}</td>
                    <td width="12.5%" style="text-align:right; font-size: 10px;">{{ number_format(0, 2) }}</td>
                </tr>
                @php
                    $ss++;
                @endphp
                @endforeach
            </table>
        </div>

    </page>

</body>

</html>
