<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>STATEMENT OF CASHFLOW FOR THE PERIOD ENDING
    {{ strtoupper(strtolower(date('F Y', strtotime($header->start_period)))) }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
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
            height: 40px;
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

<?php
function formatNumber($value)
{
    $formatted_val = '';

    if ($value < 0) {
        $formatted_val = '(' . number_format($value, 2) . ')';
    }

    if ($value > 0) {
        $formatted_val = number_format($value, 2);
    }

    return $formatted_val;
}

$page_count = 1;
?>

<body>

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @include('Finance.Gardens.PrintingForms.FinancialStatement.Cashflow.component.statement-of-cashflow-header')

        <div id="table-container" style="position: relative; top:16mm; bottom:0mm; width:285mm; ">
            <table style='width:100%;'>
                @php
                    $row_count = 1;
                    $total_prev = 0;
                    $total_current = 0;
                    $total_crj = 0;
                    $total_crb = 0;
                    $total_dv = 0;
                    $total_jv = 0;
                @endphp
                @foreach ($data as $main_key => $secondary)
                    <tr>
                        <td width="100%"
                            style="text-align:left; margin-top:0mm; margin-bottom:0mm; left:0mm; font-size: 12px; font-weight:bold;"
                            colspan="8">
                            {{ $main_key }}
                        </td>
                    </tr>
                    @foreach ($secondary as $secondary_key => $sub_data)
                        @if (count($sub_data) > 0)
                            @php
                                $sub_prev = 0;
                                $sub_current = 0;
                                $sub_crj = 0;
                                $sub_crb = 0;
                                $sub_dv = 0;
                                $sub_jv = 0;
                            @endphp

                            <tr>
                                <td width="100%"
                                    style="text-align:left; margin-top:0mm; margin-bottom:0mm; padding-left:3mm; font-size: 11px; font-weight:bold;"
                                    colspan="8">
                                    {{ $secondary_key }}
                                </td>
                            </tr>
                            @foreach ($sub_data as $value)
                                @php
                                    $row_total_prev =
                                        $value['dv_prev'] + $value['jv_prev'] + $value['crb_prev'] + $value['crj_prev'];
                                    $row_total_current = $value['dv'] + $value['jv'] + $value['crb'] + $value['crj'];
                                @endphp
                                <tr>
                                    <td width="25%"
                                        style="text-align:left; margin-top:0mm; margin-bottom:0mm; padding-left:7mm; font-size: 10px;">
                                        {{ $value['account_name'] == '' ? 'NOT DEFINED' : $value['account_name'] }}</td>
                                    <td width="10.7%"
                                        style="text-align:right;  font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($row_total_prev) }}
                                    </td>
                                    <td width="10.7%"
                                        style="text-align:right; font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($value['dv']) }}
                                    </td>
                                    <td width="10.7%"
                                        style="text-align:right; font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($value['crj']) }}</td>
                                    <td width="10.7%"
                                        style="text-align:right; font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($value['crb']) }}</td>
                                    <td width="10.7%"
                                        style="text-align:right; font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($value['jv']) }}</td>

                                    <td width="10.7%"
                                        style="text-align:right; font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($row_total_current) }}</td>

                                    <td width="10.7%"
                                        style="text-align:right; font-size: 10px; margin-top:0mm; margin-bottom:0mm;">
                                        {{ formatNumber($row_total_prev + $row_total_current) }}
                                    </td>
                                </tr>
                                @php

                                    $sub_prev += $row_total_prev;
                                    $sub_current += $row_total_current;
                                    $sub_crj += $value['crj'];
                                    $sub_crb += $value['crb'];
                                    $sub_dv += $value['dv'];
                                    $sub_jv += $value['jv'];

                                    if (strlen($value['account_name']) > 41) {
                                        $row_count += 2;
                                        if (strlen($value['account_name']) >= 50) {
                                            $row_count += 1;
                                        }
                                    } else {
                                        $row_count++;
                                    }

                                @endphp

                                @if ($row_count > ($page_count == 1 ? 33 : 37))
                                    @php
                                        $row_count = 1;
                                        $page_count++;
                                    @endphp

                                    @include('Finance.Gardens.PrintingForms.FinancialStatement.Cashflow.component.breaker')
                                @endif
                                {{-- END SUB DATA --}}
                            @endforeach

                            <tr
                                style="border-top: solid 1px #A7A7A7; border-bottom: solid 1px #A7A7A7; margin-top:0mm; margin-bottom:0mm;">
                                <td width="25%"
                                    style="text-align:right; margin-top:0mm; margin-bottom:0mm; font-weight:bold; left:10mm; font-size: 10px;">
                                    TOTAL:</td>
                                <td width="10.7%"
                                    style="text-align:right;  font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_prev == 0 ? '-' : formatNumber($sub_prev) }}
                                </td>
                                <td width="10.7%"
                                    style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_dv == 0 ? '-' : formatNumber($sub_dv) }}
                                </td>
                                <td width="10.7%"
                                    style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_crj == 0 ? '-' : formatNumber($sub_crj) }}</td>
                                <td width="10.7%"
                                    style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_crb == 0 ? '-' : formatNumber($sub_crb) }}</td>
                                <td width="10.7%"
                                    style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_jv == 0 ? '-' : formatNumber($sub_jv) }}</td>

                                <td width="10.7%"
                                    style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_current == 0 ? '-' : formatNumber($sub_current) }}</td>

                                <td width="10.7%"
                                    style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                                    {{ $sub_prev + $sub_current == 0 ? '-' : formatNumber($sub_prev + $sub_current) }}
                                </td>
                            </tr>
                            @php
                                $row_count += 2;
                                $total_prev += $sub_prev;
                                $total_current += $sub_current;
                                $total_crj += $sub_crj;
                                $total_crb += $sub_crb;
                                $total_dv += $sub_dv;
                                $total_jv += $sub_jv;
                            @endphp
                            @if ($row_count > ($page_count == 1 ? 33 : 37))
                                @php
                                    $row_count = 1;
                                    $page_count++;
                                @endphp

                                @include('Finance.Gardens.PrintingForms.FinancialStatement.Cashflow.component.breaker')
                            @endif
                            {{-- END SUB KEY --}}
                        @endif
                    @endforeach

                    {{-- add counter --}}
                    <tr
                        style="border-top: solid 1px #A7A7A7; border-bottom: solid 1px #A7A7A7; margin-top:0mm; margin-bottom:0mm;">
                        <td width="25%"
                            style="text-align:right; margin-top:0mm; margin-bottom:0mm; font-weight:bold; left:10mm; font-size: 10px;">
                            {{ $main_key }} TOTAL:</td>
                        <td width="10.7%"
                            style="text-align:right;  font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            {{ $total_prev == 0 ? '-' : formatNumber($total_prev) }}
                        </td>
                        <td width="10.7%"
                            style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            {{ $total_dv == 0 ? '-' : formatNumber($total_dv) }}
                        </td>
                        <td width="10.7%"
                            style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            {{ $total_crj == 0 ? '-' : formatNumber($total_crj) }}</td>
                        <td width="10.7%"
                            style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            {{ $total_crb == 0 ? '-' : formatNumber($total_crb) }}</td>
                        <td width="10.7%"
                            style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            {{ $total_jv == 0 ? '-' : formatNumber($total_jv) }}</td>

                        <td width="10.7%"
                            style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            {{ $total_current == 0 ? '-' : formatNumber($total_current) }}</td>

                        <td width="10.7%"
                            style="text-align:right; font-size: 10px; font-weight:bold; margin-top:0mm; margin-bottom:0mm;">
                            c
                            {{ $total_prev + $total_current == 0 ? '-' : formatNumber($total_prev + $total_current) }}
                        </td>
                    </tr>
                    @php
                        $row_count += 2;
                    @endphp
                    @if ($row_count > ($page_count == 1 ? 33 : 37))
                        @php
                            $row_count = 1;
                            $page_count++;
                        @endphp

                        @include('Finance.Gardens.PrintingForms.FinancialStatement.Cashflow.component.breaker')
                    @endif
                    {{-- END MAIN KEY --}}
                @endforeach
            </table>
        </div>

    </page>

</body>

</html>
