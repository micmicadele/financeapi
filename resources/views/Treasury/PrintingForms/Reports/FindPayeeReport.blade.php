<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>FIND PAYEE REPORT</title>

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
                    <th colspan="10">
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            <strong>ETERNAL GARDENS GROUP</strong>
                        </div> <br />
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            FIND PAYEE REPORT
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
                <tr style="background-color:gray">
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">DV No</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">DV Date</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Payee</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Amount</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Particulars</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Check #</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Check Date</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Check Amount
                    </th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Check Status
                    </th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Transmit</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($data as $row)
                    <tr>
                        <td width="7%" style="font-size:11px; padding:1mm; font-weight: bold;" align="left">
                            {{ $row->dv_number ?? '' }}
                        </td>

                        <td width="7%" style="font-size:11px; padding:1mm;" align="left">
                            {{ $row->dv_date ?? '' }}
                        </td>

                        <td width="16%" style="font-size:11px; padding:1mm;" align="left">
                            {{ $row->payee ?? '' }}
                        </td>

                        <td width="7%" style="font-size:11px; padding:1mm; font-weight: bold;" align="right">
                            {{ $row->vouchers_payable != '-' && $row->vouchers_payable ? number_format($row->vouchers_payable, 2) : '-' }}
                        </td>

                        <td width="33%" style="font-size:11px; padding:1mm;" align="left">
                            {{ $row->particulars ?? '' }}
                        </td>

                        <td width="7%" style="font-size:11px; padding:1mm;" align="left">
                            {{ $row->check_number ?? '' }}
                        </td>

                        <td width="7%" style="font-size:11px; padding:1mm;" align="left">
                            {{ $row->check_date ?? '' }}
                        </td>

                        <td width="7%" style="font-size:11px; padding:1mm; font-weight: bold;" align="right">
                            {{ $row->check_amount != '-' && $row->check_amount ? number_format($row->check_amount, 2) : '-' }}

                        </td>

                        <td width="7%" style="font-size:11px; padding:1mm; font-weight: bold;" align="left">
                            {{ $row->check_status ?? '' }}
                        </td>

                        <td width="10%" style="font-size:11px; padding:1mm; font-weight: bold;" align="center">
                            {{ $row->transmit_date ?? '' }} <br />
                            {{ $row->transmit_for ?? '' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>

        </table>


    </page>
</body>

</html>
