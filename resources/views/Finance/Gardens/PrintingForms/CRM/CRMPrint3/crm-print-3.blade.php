<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 150px 20px 70px;
            font-family: Helvetica;
        }

        header {
            position: fixed;
            top: -140px;
            width: 100%;
        }

        footer {
            position: fixed;
            bottom: -80px;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm3-header-main', [
        'header' => $header,
    ])
    @include('Finance.components.page-footer', ['footer_details' => $header])

    @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.area-summary')

    @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.year-summary')

    @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.combine-summary')

</body>

</html>
