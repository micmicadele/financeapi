<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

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
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="50mm" backbottom="5mm" backleft="1mm" backright="1mm">

        @include('Finance.PrintingForms.CRM.Branch.CRMPrint3.body.area-summary')

        @include('Finance.PrintingForms.CRM.Branch.CRMPrint3.body.year-summary')

        @include('Finance.PrintingForms.CRM.Branch.CRMPrint3.body.combine-summary')

        @include('Finance.components.page-footer', ['footer_remarks' => $header['footer_remarks']])

    </page>
</body>

</html>
