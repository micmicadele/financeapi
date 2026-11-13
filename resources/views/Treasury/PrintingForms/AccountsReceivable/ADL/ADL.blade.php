<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Account Detail Listing</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px 10px 10px;
            /* top right bottom left */
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e;' width="100%">
            <thead>
                <tr>
                    <th colspan="6">
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            <strong>ETERNAL GARDENS GROUP</strong>
                        </div> <br />
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            ACCOUNT DETAIL LISTING
                        </div>
                        <br />
                        <div style='position:absolute; left:2mm; font-size:10px;'>
                            <b>Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | PeopleHub
                            </b>
                        </div><br />
                    </th>
                </tr>
                <tr style="background-color:#E3E3E3">
                    <th style="font-size: 15px; font-weight: bold;  text-align: center;" align="center">Ref No</th>
                    <th style="font-size: 15px; font-weight: bold;  text-align: center;" align="center">Ref Date</th>
                    <th style="font-size: 15px; font-weight: bold;  text-align: center;" align="center">Doc No</th>
                    <th style="font-size: 15px; font-weight: bold;  text-align: center;" align="center">Particulars</th>
                    <th style="font-size: 15px; font-weight: bold;  text-align: center;" align="center">Debit</th>
                    <th style="font-size: 15px; font-weight: bold;  text-align: center;" align="center">Credit</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($data as $codes)
                    <tr>
                        <td colspan="6" style="font-size:22px; padding:3mm; font-weight: bold;" align="left">
                            {{ $codes['code'] }}
                        </td>
                    </tr>

                    @foreach ($codes['data'] as $row)
                        <tr>
                            <td width="10%" style="font-size:14px; padding-left:1mm; font-weight: bold;"
                                align="left">
                                {{ $row->dvnumber ?? '' }}
                            </td>

                            <td width="10%" style="font-size:14px; padding-left:1mm;" align="left">
                                {{ $row->dvdate ?? '' }}
                            </td>


                            <td width="10%" style="font-size:14px; padding-left:1mm;" align="left">
                                {{ $row->refdoc ?? '' }}
                            </td>


                            <td width="40%" style="font-size:14px; padding-left:1mm; font-weight: bold;"
                                align="left">
                                {{ $row->particulars ?? '' }}
                            </td>

                            <td width="15%" style="font-size:14px; padding-right:1mm;" align="right">
                                {{ (int) $row->debit > 0 ? number_format($row->debit, 2) : '-' }}
                            </td>

                            <td width="15%" style="font-size:14px; padding-right:1mm;" align="right">
                                {{ (int) $row->credit > 0 ? number_format($row->credit, 2) : '-' }}
                            </td>

                        </tr>
                    @endforeach
                @endforeach
            </tbody>

        </table>


    </page>
</body>

</html>
