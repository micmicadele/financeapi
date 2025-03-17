</table>

<footer>
    <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
        <tr>
            <td style='text-align: left; width: 50%; font-size:9px;'>
                <b>{{ date('j-F Y h:i a') }}</b>
            </td>
            <td style="text-align: right; width: 50%; font-size:9px;">
                <strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>

<div style="page-break-after: always; "></div>
<div style=" position:absolute; width:100%; height:6mm; top: -15mm">
    <table border='1' style='font-size:11px; color:#222;'>
        <tr>
            <td colspan="4" class="no-border">
                <!-- Header Section -->
                <div>
                    <h2 class="highlight-header"><b>JOURNAL VOUCHER</b></h2>
                    <div class="header-logo">
                        <img src="eg_logo.png" alt="Logo" />
                    </div>
                    <div class="header-refno">
                        <h2><strong>No. {{ $data['jvnumber'] }}</strong></h2>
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
                        <td style="border: none; border-bottom: 1px solid #ccc;">
                            <b>Book Date:</b> {{ $data['bookdate'] }}
                        </td>
                    </tr>
                    <tr>
                        <td style="width:240px; border: none; border-bottom: 1px solid #ccc;">
                            <b>Date Prepared:</b> {{$data['jvdate']}}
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

<table style="font-size:9px; position:relative; width:101%;  left:0mm; top:60mm; color:#222;">
    <tr>
        <th>Account Code</th>
        <th colspan="2" style="text-align: center;">Account Name</th>
        <th style="text-align: center;">Debit</th>
        <th style="text-align: center;">Credit</th>
    </tr>