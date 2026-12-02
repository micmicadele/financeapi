<!doctype html>
<html lang="en">

<meta charset="UTF-8">
<title>RFV</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <style>
        @page {
            margin: 5px 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            font-size: 12px
        }

        body {
            font-family: Arial, sans-serif;
            margin: 2px;
            padding: 0;
        }

        footer {
            position: fixed;
            bottom: 5px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .divider {
            border-top: 2px dashed black;
            margin: 5px 0;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .rfv-head tr {
            border: none;
            font-size: 12px;
            line-height: 1.2;
        }

        .bordered th,
        .bordered td {
            border: 1px solid black;
            padding: 1px;
            text-align: center;
        }

        .no-border th,
        .no-border td {
            border: none;
            padding: 1px;
            font-size: 11px;
        }

        td {
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
            padding: 4px;
        }

        .page-break {
            page-break-after: always;
        }

        .signature-block {
            border-collapse: separate;
            border-spacing: 3px;
            line-height: 0.9;
            padding: 0;
            margin: 0;
            page-break-inside: avoid;
        }

        .signature-block td {
            padding: 0;
        }

        .rfv-footer {
            page-break-inside: avoid;
        }

        .detail-row td {
            padding-top: 1px !important;
            padding-bottom: 1px !important;
            line-height: 0.9;
        }
    </style>

</head>

<body>
    @php
        $logo = 'eg.png';

        $remarks = $rfv_head['remarks'] ?? ($rfv_head->remarks ?? '');

        $rowsPerPage = 12;

        // reduce 1 row per 100 characters
        $reduction = floor(strlen($remarks) / 100);

        $rowsPerPage = max(1, $rowsPerPage - $reduction);

        $chunks = $final->chunk($rowsPerPage);
        $grandDebit = $final->sum('debit');
        $grandCredit = $final->sum('credit');
        $chknumber = '';
        if (!empty($body) && is_iterable($body)) {
            foreach ($body as $rfv_head) {
                $chknumber = $rfv_head->chknumber ?? ($rfv_head['chknumber'] ?? $chknumber);
            }
        }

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

    @foreach ($chunks as $pageIndex => $pageRows)


        <div>
            @for ($i = 0; $i < 2; $i++)
                <table style="font-size: 12px; width: 100%">
                    <tr>
                        <td colspan=3>
                            <div style="font-weight: bold; text-transform: uppercase;">REVOLVING FUND VOUCHER</div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan=1 style="width:10%">
                            <img src="{{ $logo }}" width="auto" height="50" />
                        </td>
                        <td style="width: 75%" align="left">
                            <div style="text-transform: uppercase; font-weight: bold;">
                                {{ trim($header->business_name) }}</div>
                            <div style="text-transform: uppercase;">{{ trim($header->branch_address) }}</div>
                        </td>
                        <td style="width: 15%">
                            <div><b> NO. {{ trim($header->rfv_number) }}</b></div>
                        </td>
                    </tr>

                </table>
                <table class="no-border" style="width: 100%;">
                    @foreach ($body as $rfv_head)
                        <tr class="rfv-head">
                            <th style="text-align: left; width: 13%;">Pay To</th>
                            <td style="text-align: left; width: 70%;">: {{ $rfv_head['payee'] ?? $rfv_head->payee }}
                            </td>

                            <!-- Empty for alignment -->
                            <td style="width: 5%;"></td>
                            <td style="width: 12%;"></td>
                        </tr>
                        <tr class="rfv-head">
                            <th style="text-align: left;">Amount in words</th>
                            <td style="text-align: left;">: {{ $rfv_head['amountStr'] ?? $rfv_head->amountStr }}</td>
                            <th style="text-align: left;">Date</th>
                            <td style="text-align: left;">: {{ $rfv_head['rfvdate'] ?? $rfv_head->rfvdate }}</td>
                        </tr>
                        <tr class="rfv-head">
                            <th style="text-align: left;">In Payment for</th>
                            <td style="text-align: left;">: {{ $rfv_head['remarks'] ?? $rfv_head->remarks }}</td>
                            <th style="text-align: left;">Amount</th>
                            <td style="text-align: left;">:
                                {{ number_format($rfv_head['rfvamount'] ?? $rfv_head->rfvamount, 2) }}</td>
                        </tr>
                    @endforeach
                </table>

                <table>
                    @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rfv-table-header')
                    <tbody>


                        @foreach ($pageRows as $row)
                            <tr style="font-size: 12px; border-left: 1px solid black; line-height: 1;">
                                <td style="width: 15%; text-align:left; border-left: 1px solid black; padding: 2px;">
                                    {{ $row['acctcode'] }}</td>
                                <td style="width: 60%; text-align:left; border-left: 1px solid black; padding: 2px;">
                                    {{ $row['acctname'] }}</td>
                                <td style="width: 12.5%; text-align:right; border-left: 1px solid black; padding: 2px;">
                                    {{ $row['debit'] != 0 ? number_format($row['debit'], 2) : '' }}
                                </td>
                                <td
                                    style="width: 12.5%; text-align:right; border-left: 1px solid black; border-right: 1px solid black; padding: 2px;">
                                    {{ $row['credit'] != 0 ? number_format($row['credit'], 2) : '' }}
                                </td>
                            </tr>
                            @php
                                $pageDebit = collect($pageRows)->sum('debit');
                                $pageCredit = collect($pageRows)->sum('credit');

                                $isLastPage = $loop->last;
                                $displayDebit = $isLastPage ? $grandDebit : $pageDebit;
                                $displayCredit = $isLastPage ? $grandCredit : $pageCredit;
                            @endphp
                        @endforeach

                        @for ($k = $pageRows->count(); $k < $rowsPerPage; $k++)
                            <tr style="font-size: 12px; border-left: 1px solid black; line-height: 1;">
                                <td style="width: 15%; text-align:left; border-left: 1px solid black; padding: 2px;">
                                    &nbsp;</td>
                                <td style="width: 60%; text-align:left; border-left: 1px solid black; padding: 2px;">
                                    &nbsp;</td>
                                <td style="width: 12.5%; text-align:right; border-left: 1px solid black; padding: 2px;">
                                    &nbsp;</td>
                                <td
                                    style="width: 12.5%; text-align:right; border-left: 1px solid black; border-right: 1px solid black; padding: 2px;">
                                    &nbsp;</td>
                            </tr>
                        @endfor


                        <tr style="font-size: 12px;">
                            <th colspan="2" style="text-align:right; border: 1px solid black; padding: 1px;">TOTAL:
                            </th>
                            <th style="text-align:right; border: 1px solid black; padding: 1px;">
                                {{ number_format($displayDebit, 2) }}</th>
                            <th style="text-align:right; border: 1px solid black; padding: 1px;">
                                {{ number_format($displayCredit, 2) }}</th>
                        </tr>
                    </tbody>
                </table>

                {{-- Footer --}}
                <table style="margin-top: -5px;">
                    <tr style="font-size: 12px;line-height: 1;">
                        <td style="width: 20%; border: 1px solid black; border-top: none;"><strong>Terms:</strong></td>
                        <td style="width: 20%; border: 1px solid black; border-top: none;"><strong>Due Date:</strong>
                        </td>
                        <td style="width: 40%; border: 1px solid black; border-top: none;"><strong>Check No.:
                                {{ $chknumber }}</strong></td>
                        <td style="width: 20%; border: 1px solid black; border-top: none;"><strong>Due Paid:</strong>
                        </td>
                    </tr>
                </table>

                {{-- Signatories --}}
                <table class="signature-block">
                    <tr style="font-size: 9px;">
                        <td><strong>Prepared By</strong></td>
                        <td><strong>Audited By</strong></td>
                        <td><strong>Checked By</strong></td>
                        <td><strong>Approved By</strong></td>
                        <td><strong>Received By</strong></td>
                    </tr>
                    <tr>
                        <td colspan="1">&nbsp;</td>
                    </tr>
                    <tr style="font-size: 8px; text-align: center;">
                        <td style="width: 20%; border-top: 1px solid black; padding-top: 8px;">
                            {{ $signatories->preparedby }}
                            <br />
                            {{ $signatories->preparedbyposition }}
                        </td>

                        <td style="width: 20%; border-top: 1px solid black; padding-top: 8px;">
                            {{ $signatories->auditedby }}
                            <br />
                            {{ $signatories->auditedbyposition }}
                        </td>

                        <td style="width: 20%; border-top: 1px solid black; padding-top: 8px;">
                            {{ $signatories->checkedby }}
                            <br />
                            {{ $signatories->checkedbyposition }}
                        </td>

                        <td style="width: 20%; border-top: 1px solid black; padding-top: 8px;">
                            {{ $signatories->approvedby }}
                            <br />
                            {{ $signatories->approvedbyposition }}
                        </td>

                        <td style="width: 20%; border-top: 1px solid black; padding-top: 8px;"></td>
                    </tr>

                </table>


                @if ($i === 0)
                    <div class="divider"></div>
                @endif
            @endfor
        </div>
        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

</body>

</html>
