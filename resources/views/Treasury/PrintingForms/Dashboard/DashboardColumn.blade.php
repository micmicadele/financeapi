<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    @include('Treasury.components.page-css')

    <style>
        @page {
            margin: 120px 20px 20px;
        }

        header {
            position: fixed;
            top: -110px;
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
    @include('Treasury.components.page-footer')

    <header>
        <table class="w-full border-bottom" style="font-size: 14px">
            <td>
                <div class="font-bold uppercase">{{ $head->title }}</div>
                <div class="uppercase">{{ $head->branch_details->BrLoc }}</div>
                <div style="font-style: italic;">Printed Date: {{ now()->format('F d, Y') }}</div>
                <div>Account: <span class="uppercase">{{ $head->BankName }}</span></div>
                <div>Total Amount:
                    <span class="peso-sign">&#8369;</span>{{ $head->total ? number_format($head->total, 2) : '' }}
                </div>
            </td>
        </table>
    </header>

    <table class="w-full border-spacing-none text-sm">
        <thead>
            <tr>
                @foreach ($column as $col)
                    <th class="border pa-xs">{{ $col->label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($body as $info)
                <tr>
                    @foreach ($column as $row)
                        @php
                            $field = $row->field;
                        @endphp
                        <td class="pa-xs">{{ $info->$field }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
