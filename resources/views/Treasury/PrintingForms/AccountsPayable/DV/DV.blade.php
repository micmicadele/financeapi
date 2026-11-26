<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>DV # {{ $header->dvnumber }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px;
        }

        footer {
            position: fixed;
            bottom: 10px;
            left: 0px;
            right: 0px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        table {
            border-collapse: collapse;
            /* removes space between cells */
        }

        td,
        th {
            padding: 0;
            /* adjust if you want some padding later */
        }

        td,
        th {
            line-height: 1.2;
            /* tighter text */
        }
    </style>
</head>

@php

    $logo = 'eg.png';

    if (trim($header->company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($header->company) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($header->company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($header->company) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($header->company) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }

@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <header>
            <table style="width: 100%; margin-top:5mm;">
                <tr>
                    <td
                        style="background-color:#666666; text-align: left; font-size: 18px; font-weight: bold; padding-left:15px; height:10mm; width:7%;">
                    </td>
                    <td
                        style="background-color:#999999; text-align: left; font-size: 18px; font-weight: bold; padding-left:15px; height:10mm; width:70%;">
                        DISBURSEMENT VOUCHER
                    </td>
                    <td
                        style="background-color:#999999; text-align: left; font-size: 30px; font-weight: bold; padding-left:15px; height:10mm; width:23%;">
                        NO. {{ $header->dvnumber }}
                    </td>
                </tr>
                <tr>
                    <td colspan="2"
                        style=" text-align: left; font-size: 12px; font-weight: bold; padding-left:15px; height:10mm; width:70%;">
                    </td>
                    <td
                        style="text-align: left; font-size: 12px; font-weight: bold; padding-left:15px; height:10mm; width:30%;">
                        {{ $header->transmitto && $header->transmitto != '' ? $header->dvtransmital : '' }}
                    </td>
                </tr>
            </table>

            <table style="width: 100%;">
                <tr>
                    <td style="width: 10%"> <img style="margin-left:10mm; margin-bottom: 5mm;" src={{ $logo }}
                            height=80 width="auto" /></td>
                    <td style="width: 90%; text-align:left; padding-right:10mm;">
                        <div style='margin-left:7mm;'>
                            <span style='font-size:20px; font-weight:bolder;'>
                                <b>{{ strtoupper(strtolower($header->branchName)) }}</b>
                            </span>
                            <p><span
                                    style='font-size:14px;'>{{ strtoupper(strtolower($header->branchLocation)) }}</span>
                                <br />
                                <span style='font-size:10px;'>
                                    <b>{{ strtoupper(strtolower($header->branchAddress)) }}</b>
                                </span>
                            </p>

                        </div>
                    </td>
                </tr>
            </table>


        </header>

        {{-- dv details --}}
        <table style="width: 100%; padding-left:7mm; font-size:12px;">
            <tr>
                <td style="width: 14%"> Date Prepared</td>
                <td style="width:1%;">:</td>
                <td style="width: 85%; text-align:left; padding-right:10mm;">
                    {{ $header->dvdate }}
                </td>

            </tr>

            <tr>
                <td style="width: 14%"> Payee</td>
                <td style="width:1%;">:</td>
                <td style="width: 85%; text-align:left; padding-right:10mm;">
                    {{ $header->payee }}
                </td>
            </tr>

            <tr>
                <td style="width: 14%"> Due Date</td>
                <td style="width:1%;">:</td>
                <td style="width: 85%; text-align:left; padding-right:10mm;">
                    {{ $header->duedate }}
                </td>
            </tr>

            <tr>
                <td style="width: 14%"> Term</td>
                <td style="width:1%;">:</td>
                <td style="width: 85%; text-align:left; padding-right:10mm;">
                    {{ $header->terms }}
                </td>
            </tr>
        </table>

        <span style="text-decoration:underline; font-size:13px; margin-left:7mm; margin">PARTICULARS</span>
        <p style="font-size:13px; padding-left:7mm; margin">{{ $header->particulars }}</p>

        <table style="width: 100%; padding-left:7mm; padding-right:7mm; font-size:12px;">

            <tr style="text-align: center;">
                <th style="width:15%; border: 1px solid black;">Account Code</th>
                <th style="width:55%; border: 1px solid black;">Account Title</th>
                <th style="width:15%; border: 1px solid black;">Debit</th>
                <th style="width:15%; border: 1px solid black;">Credit</th>
            </tr>

            @php
                $totalDebit = 0;
                $totalCredit = 0;
                $totalRows = 0;
            @endphp

            @foreach ($body as $acc)
                @php
                    $totalDebit += $acc['debit'];
                    $totalCredit += $acc['credit'];
                    $totalRows += max(1, ceil(strlen($acc['acctname']) / 50));

                @endphp

                <tr style="text-align: center;">
                    <td style="text-align: left;">
                        {{ $acc['acctcode'] }}
                    </td>
                    <td style="text-align: left;">
                        {{ $acc['acctname'] }}
                    </td>
                    <td style="text-align: right;">
                        {{ $acc['debit'] > 0 ? number_format($acc['debit'], 2) : '' }}
                    </td>
                    <td style="text-align: right;">
                        {{ $acc['credit'] > 0 ? number_format($acc['credit'], 2) : '' }}
                    </td>
                </tr>

                {{-- PAGE BREAK --}}
                @if ($totalRows >= 30)
                    @php
                        $totalRows = 0;
                    @endphp
                    @include('Treasury.PrintingForms.AccountsPayable.components.dv-page-break')
                @endif
                {{-- END BREAK --}}
            @endforeach

            <tr>
                <td colspan="2" style="width:70; text-align: right;">T O T A L</td>
                <td style="text-align: right; border-top:2px solid black;">
                    {{ $totalDebit > 0 ? number_format($totalDebit, 2) : '' }}
                </td>
                <td style="text-align: right; border-top:2px solid black;">
                    {{ $totalCredit > 0 ? number_format($totalCredit, 2) : '' }}
                </td>
            </tr>

        </table>


        <footer style="height:auto; margin-left:5mm; margin-right:5mm;">
            @if (count($payees) == 0)
                <p style="font-size: 9px;">{{ $header->CheckName }}</p>
            @endif
            <table style="width: 100%; font-size:10px;">
                <tr>
                    <th style="width:39%; padding-left:1%; text-align:left; border: 1px solid black;">
                        PAYMENT RECEIVED BY
                    </th>

                    <th style="width:19%; padding-left:1%; text-align:left; border: 1px solid black;">
                        CHECK DATE
                    </th>

                    <th style="width:19%; padding-left:1%; text-align:left;border: 1px solid black;">
                        BANK NAME
                    </th>

                    <th style="width:19%; padding-left:1%; text-align:left; border: 1px solid black;">
                        CHECK NUMBER
                    </th>

                </tr>
                <tr>
                    <td
                        style="width:40%; height:15mm; vertical-align:bottom; border: 1px solid black; text-align:center;">
                        (Signature over printed name)
                    </td>

                    <td
                        style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black; text-align:center;">
                        {{ $header->CheckDate }}
                    </td>

                    <td
                        style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black; text-align:center;">
                        {{ $header->CheckBank }}
                    </td>

                    <td
                        style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black; text-align:center;">
                        {{ $header->CheckNumber }}
                    </td>
                </tr>
            </table>
            <table style="width: 100%; font-size:10px; text-align:center;">
                <tr>
                    <th style="width:20%; border: 1px solid black;">
                        PREPARED BY
                    </th>

                    <th style="width:20%; border: 1px solid black;">
                        CHECKED BY
                    </th>

                    <th style="width:20%; border: 1px solid black;">
                        AUDITED BY
                    </th>

                    <th style="width:20%; border: 1px solid black;">
                        RECOMMENDING APPROVAL
                    </th>

                    <th style="width:20%; border: 1px solid black;">
                        APPROVED BY
                    </th>
                </tr>
                <tr>
                    <td style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                        {{ $signatories->preparedby }}
                    </td>

                    <td style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                        {{ $signatories->checkedby }}
                    </td>

                    <td style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                        {{ $signatories->auditedby }}
                    </td>

                    <td style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                        {{ $signatories->recommendapp }}
                    </td>

                    <td style="width:20%; height:15mm; vertical-align:bottom; border: 1px solid black;">
                        {{ $signatories->approvedby }}
                    </td>
                </tr>
            </table>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 90%; font-size:9px;'>
                        Flow | Date Printed: <b>{{ $header->dateprinted }}</b>
                        {{ $header->remi ? '| ' . $header->remi : '' }}
                    </td>
                    <td style="text-align: right; width: 10%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

        @if (count($payees) > 0)
            <div style="page-break-after: always;"></div>

            <table style="width: 100%; font-size:11px;">
                <tr>
                    <th colspan="3" style="width:15%; font-size: 13px !important;">
                        {{ strtoupper(strtolower($header->branchName)) }}
                    </th>
                </tr>
                <tr>
                    <th colspan="3" style="width:15%; font-size: 13px !important;">
                        DV NO. {{ $header->dvnumber }}
                    </th>
                </tr>
                <tr>
                    <th style="width:15%; text-align:center; border: 1px solid; background-color: gray;">
                        NAME ON CHECK
                    </th>

                    <th style="width:8%; text-align:center; border: 1px solid; background-color: gray;">
                        TIN
                    </th>

                    <th style="width:8%; text-align:center;border: 1px solid; background-color: gray;">
                        AMOUNT
                    </th>
                </tr>

                @foreach ($payees as $payee)
                    <tr>
                        <th style="width:15%; padding-left:1%; text-align:left; ">
                            {{ $payee->payee }}
                        </th>

                        <th style="width:8%; padding-left:1%; text-align:left; ">
                            {{ $payee->tin }}
                        </th>

                        <th style="width:8%; padding-right:1%; text-align:right;">
                            {{ number_format($payee->amount, 2) }}
                        </th>
                    </tr>
                @endforeach
            </table>
        @endif
    </page>
</body>

</html>
