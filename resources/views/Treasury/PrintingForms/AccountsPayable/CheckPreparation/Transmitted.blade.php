<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>LIST OF CHECKS TO BE TRANSMITTED</title>
    @include('Treasury.components.page-css')

    <style>
        @page {
            margin: 50px 20px 20px;
        }

        header {
            position: fixed;
            top: -40px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        footer {
            position: fixed;
            bottom: -20px;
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
    @php
        $count = 0;
        $tempcomp = '';
    @endphp
    <header>
        <p><b>LIST OF CHECKS TO BE TRANSMITTED TO {{ $data[0]->tfor }}</b><br /></p>
    </header>

    @include('Treasury.components.page-footer')
    <table class="w-full border-spacing-none text-xs">
        <thead>
            <tr>
                <th width='25' class='py-sm border'>NO.</th>
                <th width='135' class='py-sm border'>BRANCH</th>
                <th width='50' class='py-sm border'>DV NO.</th>
                <th width='70' class='py-sm border'>AMOUNT</th>
                <th width='200' class='py-sm border'>PAYEE</th>
                <th width='55' class='py-sm border'>CHECK NO.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $index => $info)
                <tr>
                    <td class="pa-xs text-center">{{ ++$index }}</td>
                    <td class="pa-xs">{{ $branch }}</td>
                    <td class="pa-xs text-center">{{ $info->dvno }}</td>
                    <td class="pa-xs text-right">{{ number_format(round(floatval($info->chkamt), 2), 2) }}</td>
                    <td class="pa-xs">{{ $info->payee }}</td>
                    <td class="pa-xs text-center">{{ $info->chkno }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
