<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }} </title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 130px 25px 70px 25px;
        }

        body {
            line-height: 1;
        }

        header {
            position: fixed;
            top: -120px;
            left: 0px;
            right: 0px;
            height: 110px;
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
    @include(
        'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched',
        [
            'header' => $header,
            'disacctcode' => $disacctcode,
        ]
    )

    @if ($disacctcode == '100 100')
        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched.balsheet-area',
            [
                'disarray' => $disarray,
                'disarray1' => $disarray1,
                'disarray2' => $disarray2,
                'disarray3' => $disarray3,
            ]
        )
    @elseif ($disacctcode == '100 200' || $disacctcode == '200 400')
        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched.balsheet-cr-ugp',
            ['disarray' => $disarray]
        )
    @elseif($disacctcode == '100 300')
        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched.balsheet-adv-emp',
            ['disarray' => $disarray]
        )
    @elseif($disacctcode == '100 1000')
        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched.balsheet-adv-co',
            ['disarray' => $disarray]
        )
    @elseif($disacctcode == '200 100')
        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched.balsheet-vouchers',
            ['disarray' => $disarray]
        )
    @else
        @include(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.balsheet-sched.balsheet-same',
            ['disarray' => $disarray]
        )
    @endif

    @include('Finance.components.page-footer', ['footer_details' => $header])

</body>

</html>
