<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>For Release</title>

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
        <p><b>LIST OF CHECKS FOR RELEASING</b><br /></p>
    </header>

    @include('Treasury.components.page-footer')
    <table class="w-full border-spacing-none text-xs">
        <thead>
            <tr>
                <th width='25' class="py-sm border">NO.</th>
                <th width='135' class="py-sm border">BRANCH</th>
                <th width='50' class="py-sm border">DV NO.</th>
                <th width='70' class="py-sm border">AMOUNT</th>
                <th width='200' class="py-sm border">PAYEE</th>
                <th width='55' class="py-sm border">CHECK NO.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $index => $info)
                @php
                    if ($tempcomp !== trim($info->company)) {
                        $count = 0;
                        $tempcomp = trim($info->company);
                        echo "<tr><td colspan='6' class='py-sm uppercase font-bold border-bottom'>$tempcomp</td></tr>";
                    }
                    $count++;
                @endphp
                <tr>
                    <td class='pa-xs text-center'>{{ $count }}</td>
                    <td class='pa-xs uppercase'>{{ $info->brloc }}</td>
                    <td class='pa-xs text-center'>{{ $info->dvnumber }}</td>
                    <td class='pa-xs text-right'>{{ number_format(floatval($info->checkamount), 2) }}</td>
                    <td class='pa-xs'>{{ $info->payee }}</td>
                    <td class='pa-xs text-center'>{{ $info->checknumber }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
