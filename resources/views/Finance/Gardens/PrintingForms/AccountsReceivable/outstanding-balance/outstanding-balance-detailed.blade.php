<?php

$total_balance = 0;
$total_rows = 0;

?>
<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>OUTSTANDING ADVANCES REPORT (DETAILED)</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: 1px solid black;
            text-align: center;
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <div style="position:absolute; width:250mm; height:7mm; left:0mm; top:5mm;">
            <table style="font-size:11px; text-align:center;">
                <tr>
                    <td colspan="4">
                        <table style="font-size: 14px; width: 100%;">
                            <td>
                                <div style="font-weight: bold; text-transform: uppercase;">OUTSTANDING BALANCE REPORT
                                </div>
                                <div style="text-transform: uppercase;">
                                    {{ strtoupper(strtolower($header->branch_location)) }}
                                </div>
                                <div> <b>{{ $header->name }} - {{ $header->account_name }}</b></div>
                                <div style="font-style: italic;">
                                    As of {{ strtoupper(strtolower(date('F Y', strtotime($header->cutoff)))) }}</div>
                            </td>
                        </table>
                    </td>
                </tr>

                @include('Finance.Gardens.PrintingForms.AccountsReceivable.components.outstanding-balance-detailed-header')
                @foreach ($body as $value)
                    @php

                        $maxCharsPerLine = 84; // Adjust based on actual column width in characters
                        $linesForParticulars = ceil(strlen(trim($value['particulars'])) / $maxCharsPerLine);
                        $total_rows += $linesForParticulars;
                    @endphp

                    @if ($total_rows >= 50)
                        <tr>
                            <td colspan="4">

                                @include('Finance.components.page-footer', [
                                    'footer_details' => [
                                        'print_name' => 'Outstanding Balance (Detailed)',
                                        'covered_period' => date('F Y', strtotime($header->cutoff)),
                                        'draft' => false,
                                    ],
                                ])

                            </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <div style="page-break-after:always;"></div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" style="text-align: left!important; font-size:14px!important;">
                                <div style="font-weight:
                            bold; text-transform: uppercase;">
                                    Outstanding Balance (Detailed)
                                </div>
                            </td>
                        </tr>
                        @include('Finance.Gardens.PrintingForms.AccountsReceivable.components.outstanding-balance-detailed-header')
                    @endif
                    <tr>
                        <td width='25mm' align="left">
                            {{ trim($value['refno']) }}
                        </td>
                        <td width='30mm' align="center">
                            {{ date('Y-m-d', strtotime(str_replace(':AM', '', str_replace(':PM', '', $value['refdate'])))) }}
                        </td>
                        <td width='155mm' align="left">
                            {{ trim($value['particulars']) }}
                        </td>
                        <td width='50mm' align="right">
                            {{ number_format($value['balance'], 2) }}
                        </td>
                    </tr>
                    @php
                        $total_balance += $value['balance'];
                    @endphp
                @endforeach
                @if (count($body) > 0)
                    <tr>
                        <td width='250mm' colspan="4">
                            <hr
                                style=" position: relative;
                        border: none;
                        height: 3px;
                        background: black;" />
                        </td>
                    </tr>
                    <tr style="page-break-after: never;">
                        <td width='55mm' colspan="2" align="right">&nbsp;</td>
                        <td width='155mm' align="right"><b>TOTAL:</b></td>
                        <td align="right" width="50mm"><b>@php echo number_format($total_balance,2) @endphp</b></td>
                    </tr>
                @endif
            </table>
        </div>


        @include('Finance.components.page-footer', [
            'footer_details' => [
                'print_name' => 'Outstanding Balance (Detailed)',
                'covered_period' => date('F Y', strtotime($header->cutoff)),
                'draft' => false,
            ],
        ])

    </page>
</body>

</html>
