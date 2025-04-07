<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 5mm 20px 56px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $header])
    @php
        $page_count = 0;
    @endphp

    @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.area-summary', ['page_count' => $page_count])
    @php
        if (count($areaarray) > 0 && count($myarray1) > 0) {
            $page_count++;
        }
    @endphp

    @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.year-summary', ['page_count' => $page_count])

    @php
        if (count($yeararray) > 0 && count($myarray2) > 0) {
            $page_count++;
        }
    @endphp

    @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.combine-summary', ['page_count' => $page_count])

</body>

</html>
