<!doctype html>
<html lang="en">

<meta charset="UTF-8">
<title>RFV</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
   <style>
        @page {
            margin: -5px 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            font-size: 12px
        }

        body {
            font-family: Arial, sans-serif;
            margin: 10px;
            padding: 0;
            margin-bottom: 10mm;
        }

        footer {
            position: fixed;
            bottom: 5px;
            left: 0px;
            right: 0px;
            height: 25px;
        }
        .divider {
            border-top: 2px dashed black;
            margin: 8px 0;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .rfv-head tr {
            border: none;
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
            padding: 6px;
        }

        .page-break {
            page-break-after: always;
        }
    </style>

</head>

<body>
    @php
        $rowsPerPage = 18;
        $chunks = $final->chunk($rowsPerPage);
        $grandDebit = $final->sum('debit');
        $grandCredit = $final->sum('credit');
        $chknumber = '';
        if (!empty($body) && is_iterable($body)) {
            foreach($body as $rfv_head) {
                $chknumber = $rfv_head->chknumber ?? ($rfv_head['chknumber'] ?? $chknumber);
            }
        }
    @endphp

    @include('Finance.components.page-footer', [
        'footer_details' => [
            'print_name' => 'Revolving Fund Voucher',
            'covered_period' => 'RFV # ' . trim($header->rfv_number),
            'draft' => false,
        ],
    ])

    @foreach ($chunks as $pageIndex => $pageRows)
        <div>
            @for ($i = 0; $i < 2; $i++)
                <table style="font-size: 12px;">
                    <tr>
                        <td>
                            <img src="eg_logo.png" width="250" height="60" />
                            <div style="font-weight: bold; text-transform: uppercase;">REVOLVING FUND VOUCHER</div>
                            <div style="text-transform: uppercase;">{{ trim($header->branch_location) }}</div>
                            <div><b> NO. {{ trim($header->rfv_number) }}</b></div>
                        </td>
                    </tr>
                </table>

                <table class="no-border">
                    @foreach ($body as $rfv_head)
                        <tr class="rfv-head">
                            <th>Pay To</th>
                            <td>: {{ $rfv_head['payee'] ?? $rfv_head->payee }}</td>
                            <th>No.</th>
                            <td>: {{ $rfv_head['rfvnum'] ?? $rfv_head->rfvnum }}</td>
                        </tr>
                        <tr class="rfv-head">
                            <th>Amount in words</th>
                            <td>: {{ $rfv_head['amountStr'] ?? $rfv_head->amountStr }}</td>
                            <th>Date</th>
                            <td>: {{ $rfv_head['rfvdate'] ?? $rfv_head->rfvdate }}</td>
                        </tr>
                        <tr class="rfv-head">
                            <th>In Payment for</th>
                            <td>: {{ $rfv_head['remarks'] ?? $rfv_head->remarks }}</td>
                            <th>Amount</th>
                            <td>: {{ number_format($rfv_head['rfvamount'] ?? $rfv_head->rfvamount) }}</td>
                        </tr>
                    @endforeach
                </table>

                <table>
                    @include('Finance.Gardens.PrintingForms.AccountsPayable.components.rfv-table-header')
                    <tbody>
                        @php
                            $pageDebit = $pageRows->sum('debit');
                            $pageCredit = $pageRows->sum('credit');
                        @endphp

                        @foreach ($pageRows as $row)
                            <tr style="font-size: 9px; border-left: 1px solid black; line-height: 1;">
                                <td style="width: 15%; text-align:left; border-left: 1px solid black; padding: 2px;">{{ $row['acctcode'] }}</td>
                                <td style="width: 60%; text-align:left; border-left: 1px solid black; padding: 2px;">{{ $row['acctname'] }}</td>
                                <td style="width: 12.5%; text-align:right; border-left: 1px solid black; padding: 2px;">
                                    {{ $row['debit'] != 0 ? number_format($row['debit'], 2) : '' }}
                                </td>
                                <td style="width: 12.5%; text-align:right; border-left: 1px solid black; border-right: 1px solid black; padding: 2px;">
                                    {{ $row['credit'] != 0 ? number_format($row['credit'], 2) : '' }}
                                </td>
                            </tr>
                        @endforeach

                        @for ($k = $pageRows->count(); $k < $rowsPerPage; $k++)
                            <tr style="font-size: 10px; border-left: 1px solid black; line-height: 1;">
                                <td style="width: 15%; text-align:left; border-left: 1px solid black; padding: 2px;">&nbsp;</td>
                                <td style="width: 60%; text-align:left; border-left: 1px solid black; padding: 2px;">&nbsp;</td>
                                <td style="width: 12.5%; text-align:right; border-left: 1px solid black; padding: 2px;">&nbsp;</td>
                                <td style="width: 12.5%; text-align:right; border-left: 1px solid black; border-right: 1px solid black; padding: 2px;">&nbsp;</td>
                            </tr>
                        @endfor

                        @php
                            $isLastPage = ($pageIndex === ($chunks->count() - 1));
                            $displayDebit = $isLastPage ? $grandDebit : $pageDebit;
                            $displayCredit = $isLastPage ? $grandCredit : $pageCredit;
                        @endphp

                        <tr style="font-size: 10px;">
                            <th colspan="2" style="text-align:right; border: 1px solid black; padding: 2px;">TOTAL:</th>
                            <th style="text-align:right; border: 1px solid black; padding: 2px;">{{ number_format($displayDebit, 2) }}</th>
                            <th style="text-align:right; border: 1px solid black; padding: 2px;">{{ number_format($displayCredit, 2) }}</th>
                        </tr>
                    </tbody>
                </table>

                {{-- Footer --}}
                <table style="margin-top: -5px;">
                    <tr style="font-size: 10px;">
                        <td style="width: 20%; border: 1px solid black; border-top: none;"><strong>Terms:</strong></td>
                        <td style="width: 20%; border: 1px solid black; border-top: none;"><strong>Due Date:</strong></td>
                        <td style="width: 40%; border: 1px solid black; border-top: none;"><strong>Check No.: {{ $chknumber }}</strong></td>
                        <td style="width: 20%; border: 1px solid black; border-top: none;"><strong>Due Paid:</strong></td>
                    </tr>
                </table>

                {{-- Signatories --}}
                <table style="border-collapse: separate; border-spacing: 10px 6px; width: 100%; margin-top: -10px;">
                    <tr style="font-size: 10px;">
                        <td><strong>Prepared By</strong></td>
                        <td><strong>Audited By</strong></td>
                        <td><strong>Checked By</strong></td>
                        <td><strong>Approved By</strong></td>
                        <td><strong>Received By</strong></td>
                    </tr>
                    <tr><td colspan="1">&nbsp;</td></tr>
                    <tr style="font-size: 10px;">
                        <td style="width: 20%; border-top: 1px solid black;">{{ $signatories->preparedby ?: $signatories->rrfpreparedby }}</td>
                        <td style="width: 20%; border-top: 1px solid black;">{{ $signatories->auditedby }}</td>
                        <td style="width: 20%; border-top: 1px solid black;">{{ $signatories->checkedby ?: $signatories->rrfcheckedby }}</td>
                        <td style="width: 20%; border-top: 1px solid black;">{{ $signatories->approvedby ?: $signatories->rrfnotedby }}</td>
                        <td style="width: 20%; border-top: 1px solid black;"></td>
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
