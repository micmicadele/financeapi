<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CASH RECEIPTS JOURNAL</title>
    <style>
        @page {
            margin: 70px 25px;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -40px;
            width: 100%;
        }

        .page-footer-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }

        .page-footer-table td {
            border-top: 1px solid #a7a7a7;
            padding-top: 3px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .content {
            width: 100%;
        }
    </style>
</head>

<body>
    <div class="footer">
        <table class="page-footer-table" width="100%">
            <tr>
                <td style="text-align: left;">
                    <b>Finance v2 | Run Date: {{ now()->format('j-F Y h:i a') }} | CASH RECEIPTS JOURNAL |
                        {{ $header['start_period'] }} - {{ $header['end_period'] }} </b>
                </td>
                <td style="text-align: right;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        @foreach ($body as $parent => $section)
            @php $orsource_row_counter = $account_row_counter = $gpc_row_counter = 0; @endphp

            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.orsource-body', [
                'child_key' => 'orsource',
                'child' => $section,
                'child_val' => $section['orsource'],
            ])

            @if (count($section['accounts']) > 0)
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.accounts-body', [
                    'child_key' => 'accounts',
                    'child' => $section,
                    'child_val' => $section['accounts'],
                ])
            @endif

            @if (count($section['gpc']) > 0 && count($section['gpc']['lots']) > 0)
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.gpc-body', [
                    'child_key' => 'gpc',
                    'child' => $section,
                    'child_val' => $section['gpc'],
                ])
            @endif
        @endforeach

        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.jv-body', [
            'jv_info' => $jv_info,
        ])

        @if (!empty($breakdown))
            <div style="page-break-after: always;"></div>

            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.breakdown', [
                'breakdown' => $breakdown,
                'jvno' => $header['jvno'],
            ])
        @endif
    </div>
</body>

</html>
