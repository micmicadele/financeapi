<?php

$total_balance = 0;
?>
<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>OUTSTANDING ADVANCES REPORT</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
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

        @include('Finance.components.page-footer', [
            'footer_details' => [
                'print_name' => 'Outstanding Balance',
                'covered_period' => date('F Y', strtotime($header->cutoff)),
                'draft' => false,
            ],
        ])

        <div style="position:absolute; width:250mm; height:7mm; left:0mm; top:5mm;">
            <table style="font-size:11px; text-align:center;">
                <tr>
                    <td colspan="3">
                        <table style="font-size: 14px; width: 100%;">
                            <td>
                                <div style="font-weight: bold; text-transform: uppercase;">OUTSTANDING ADVANCES REPORT
                                </div>
                                <div style="text-transform: uppercase;">
                                    {{ strtoupper(strtolower($header->branch_location)) }}
                                </div>
                                <div> <b>{{ $header->acctcode }} - {{ $header->account_name }}</b></div>
                                <div style="font-style: italic;">
                                    As of {{ strtoupper(strtolower(date('F Y', strtotime($header->cutoff)))) }}</div>
                            </td>
                        </table>
                    </td>
                </tr>

                @include('Finance.Gardens.PrintingForms.AccountsReceivable.components.outstanding-balance-header')
                @php
                    $total_rows = 0;
                @endphp
                @foreach ($body as $value)
                    @php
                        $total_rows += 1;
                    @endphp

                    @if ($total_rows >= 36)
                        <tr>
                            <td colspan="3">

                                @include('Finance.components.page-footer', [
                                    'footer_details' => [
                                        'print_name' => 'Outstanding Balance',
                                        'covered_period' => date('F Y', strtotime($header->cutoff)),
                                        'draft' => false,
                                    ],
                                ])

                            </td>
                        </tr>
                        <tr>
                            <td colspan="3">
                                <div style="page-break-after:always;"></div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" style="text-align: left!important; font-size:14px!important;">
                                <div style="font-weight:
                    bold; text-transform: uppercase;">
                                    OUTSTANDING ADVANCES REPORT
                                </div>
                            </td>
                        </tr>
                        @include('Finance.Gardens.PrintingForms.AccountsReceivable.components.outstanding-balance-header')
                    @endif
                    <tr>
                        <td width='10mm' align="center">
                            {{ $value['no'] }}.
                        </td>
                        <td width='140mm' align="left" style="padding-left:2mm;">
                            {{ trim($value['disname']) }}
                        </td>
                        <td width='40mm' align="right" style="padding-right:2mm;">
                            {{ number_format($value['balance'], 2) }}
                        </td>
                    </tr>
                @endforeach

                @if (count($body) > 0)
                    <tr>
                        <td width='190mm' colspan="3">
                            <hr
                                style=" position: relative;
                border: none;
                height: 3px;
                background: black;" />
                        </td>
                    </tr>
                    <tr style="page-break-after: never;">
                        <td width='150mm' colspan="2" align="right"><b>TOTAL:</b></td>
                        <td align="right"><b>@php echo number_format($header->total_balance,2) @endphp</b></td>
                    </tr>
                @endif
            </table>

    </page>
</body>

</html>
