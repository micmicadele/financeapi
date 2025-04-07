<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>FORWARDED BALANCE</title>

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
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'>
            </div>
            <div
                style='text-align:center;position:absolute; width:181mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>
                &nbsp;&nbsp;&nbsp;<b>FORWARDED BALANCE</b></div>
            <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:4mm;'>
                <img src="eg_logo.png" width=250 height=70 />
            </div>
            </div>
            <br />
            <div style='position:absolute; text-align:right; width:100mm; right:0mm; top:11mm; font-size:11px;'>
                <b>{{ $header->branch_location }}</b>
            </div>
            <div style='position:absolute; text-align:right; width:100mm; right:0mm; top:16mm; font-size:10px;'>
                {{ $header->branch_address }}
            </div>

            <div style='position:absolute; left:5mm; top:26mm; font-size:12px'>
                Employee Name: <b>{{ $header->account_name }}</b>
            </div>
            <div style='position:absolute; text-align:right; width:100mm; right:0mm; top:26mm; font-size:12px'>
                {{ $header->acctcode }} - {{ $header->acctname }}
            </div>


            <div style='position:absolute; width:181mm; height:7mm; left:0mm; top:36mm;'>

                <table cellspacing='0' cellpadding='0' border='1' style='font-size:11px;'>
                    <tr>
                        <th width='25mm' style="text-align:center" bgcolor='#C0C0C0'>
                            Reference #
                        </th>
                        <th width='21mm' style="text-align:center" bgcolor='#C0C0C0'>
                            Date
                        </th>
                        <th width='83mm' style="padding-left:2mm; text-align:left" bgcolor='#C0C0C0'>
                            Particular(s)
                        </th>
                        <th width='20mm' style="padding-right:2mm; text-align:right" bgcolor='#C0C0C0'>
                            Debit
                        </th>
                        <th width='20mm' style="padding-right:2mm; text-align:right" bgcolor='#C0C0C0'>
                            Credit
                        </th>
                        <th width='20mm' style="padding-right:2mm; text-align:right" bgcolor='#C0C0C0'>
                            Balance
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>


        <table cellspacing='0' cellpadding='0'
            style='font-size:9px;  top:38mm; left:0mm; position:relative; width:100mm; height:7mm; '>
            @foreach ($body as $value)
                @php
                    $total_rows = 0;
                @endphp
                <tr>
                    <td width='25mm' align="center">
                        {{ $value[''] }}
                    </td>
                    <td width='21mm' align="center">
                        {{ $value[''] }}
                    </td>
                    <td width='83mm' align="left" style="padding-left:2mm;">
                        {{ $value[''] }}
                    </td>
                    <td width='20mm' align="right" style="padding-right:2mm;">
                        {{ $value[''] }}
                    </td>
                    <td width='20mm' align="right" style="padding-right:2mm;">
                        {{ $value[''] }}
                    </td>
                    <td width='20mm' align="right" style="padding-right:2mm;">
                        {{ $value[''] }}
                    </td>
                </tr>
                @php
                    $total_rows += 1;
                @endphp
                @if ($total_rows > 20)
        </table>
        @endif
        @endforeach
        </table>


    </page>
</body>

</html>
