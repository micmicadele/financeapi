<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PCV</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }
    </style>
</head>

@php

    $logo = 'eg.png';

    if (trim($header->branch->Company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($header->branch->Company) == 'CREMATORY') {
        $logo = 'ecc.png';
    } elseif (trim($header->branch->Company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($header->branch->Company) == 'KIA') {
        $logo = 'plmi.png';
    } elseif (trim($header->branch->Company) == 'GARDEN PAWS') {
        $logo = 'pet.png';
    }

@endphp

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">


        <div style="position:absolute; width:200mm; height:7mm; left:0mm; top:0mm;">

            {{-- Header --}}
            @include('Treasury.PrintingForms.DebitCreditMemo.components.dmcm-table-header', [
                'header' => $header,
            ])

            {{-- Cutting Line for Scissors --}}
            <div style="border-top: 1px dashed black; margin: 4mm 0;"></div>
            {{-- Cutting Line for Scissors --}}

            @include('Treasury.PrintingForms.DebitCreditMemo.components.dmcm-table-header', [
                'header' => $header,
            ])

        </div>

    </page>
</body>

</html>
