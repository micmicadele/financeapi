<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CASH RECEIPTS JOURNAL</title>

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
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">

        {{-- @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.header.main-header', [
            'header' => $header,
        ]) --}}

        @foreach ($body as $parent => $child)
            @foreach ($child as $child_key => $child_val)
                @php
                    $orsource_row_counter = $account_row_counter = $gpc_row_counter = 0;
                @endphp

                {{-- ORSOURCE HERE --}}
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.orsource-body', [
                    'child_key' => $child_key,
                    'child' => $child,
                ])

                {{-- ACCOUNTS HERE --}}
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.accounts-body', [
                    'child_key' => $child_key,
                    'child' => $child,
                ])

                {{-- GPC HERE --}}
                @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.gpc-body', [
                    'child_key' => $child_key,
                    'child' => $child,
                ])
            @endforeach
        @endforeach

        {{-- JV INFO HERE --}}
        @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.jv-body', [
            'jv_info' => $jv_info,
        ])


        @if ($breakdown && count($breakdown) > 0)
            <div style="page-break-after: always; "></div>

            {{-- BREAKDOWN HERE --}}
            @include('Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.body.breakdown', [
                'breakdown' => $breakdown,
                'jvno' => $header['jvno'],
            ])
        @endif

        {{-- @include('Finance.components.page-footer', ['footer_details' => (array) $header]) --}}

    </page>
</body>

</html>
