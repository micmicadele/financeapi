<!-- Define header and footer blocks before your content -->
<header>
    <div style=" position:absolute; width:100%; height:6mm; top:-15mm;">
        <table border='1' style='font-size:11px; color:#222;'>
            <tr>
                <td colspan="4" class="no-border">
                    <!-- Header Section -->
                    <div
                        style="position:absolute; width:15mm; height:8mm; left:0mm; top:10mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
                    </div>

                    <div
                        style='text-align:left; position:absolute; width:187mm; height:8mm; left:16mm; top:10mm; background:#E3E3E3; font-size:24px; '>
                        <b>DISBURSEMENT VOUCHER</b></h2>
                    </div>
                    <div>
                        <div class="header-logo">
                            <img src="eg_logo.png" alt="Logo" />
                        </div>
                        <div class="header-refno">
                            <h2><strong>No. {{ $data['dvnumber'] }}</strong></h2>
                        </div>

                        <div style="position:absolute; top: 81px; left: 241px; font-size: 24px; color:black;">
                            <b><strong>{{ strtoupper($header['brloc']) }}</strong></b><br />
                        </div>
                        <div style="position:absolute; top: 101px; left: 50px;  font-size: 24px;">
                            <p class="branch-address">{{ strtoupper($header['address']) }}</p>
                        </div>
                    </div>

                    <!-- Header Details -->
                    <table
                        style="font-size:11px; position:absolute; top: 38mm; height:70mm; left:0mm; color:#222; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width:240px; border: none; border-bottom: 1px solid #ccc;">
                                <b>Date Prepared:</b> {{$data['dvdate']}}
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 30%; border: none; border-bottom: 1px solid #ccc; word-wrap: break-word;">
                                <b>Payee:</b> {{ $data['payee'] }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 1px solid #ccc;">
                                <b>Due Date:</b> {{ $data['duedate'] }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 1px solid #ccc;">
                                <b>Terms:</b> {{ $data['terms'] }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="padding-right: 20px;border: none; border-bottom: 1px solid #ccc; padding-left: 10px; text-align: left; word-wrap: break-word; ">
                                <b>PARTICULARS:</b>
                                < {{ $data['particulars'] }}
                            </td>
                        </tr>
                    </table>

                </td>
            </tr>
        </table>
    </div>
</header>