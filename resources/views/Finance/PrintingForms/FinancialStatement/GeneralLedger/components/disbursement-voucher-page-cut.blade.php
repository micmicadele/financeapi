</table>

@include('Finance.components.page-footer', ['footer_details' => []])

<div style="page-break-after: always; "></div>
<div style=" position:absolute; width:100%; height:6mm; ">
    <table border='1' style='font-size:11px; color:#222;'>
        <tr>
            <td colspan="4" class="no-border">
                <!-- Header Section -->
                <div>
                    <h2 class="highlight-header"><b>DISBURSEMENT VOUCHER</b></h2>
                    <div class="header-logo">
                        <img src="eg_logo.png" alt="Logo" />
                    </div>
                    <div class="header-refno">
                        <h2><strong>No. {{ $data['dvnumber'] }}</strong></h2>
                    </div>

                    <div>
                        <strong>{{ strtoupper($header['brloc']) }}</strong><br />
                        <p class="branch-address">{{ strtoupper($header['address']) }}</p>
                    </div>
                </div>

                <!-- Header Details -->
                <table>
                    <tr>
                        <th>Date Prepared:</th>
                        <td style="width: 165mm">{{ $data['dvdate'] }}</td>
                    </tr>
                    <tr>
                        <th>Payee:</th>
                        <td>{{ $data['payee'] }}</td>
                    </tr>
                    <tr>
                        <th>Due Date:</th>
                        <td>{{ $data['duedate'] }}</td>
                    </tr>
                    <tr>
                        <th>Terms:</th>
                        <td>{{ $data['terms'] }}</td>
                    </tr>
                    <tr>
                        <th>Particulars:</th>
                        <td>{{ $data['particulars'] }}</td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Table Header -->
        <tr>
            <th>Account Code</th>
            <th colspan="2">Account Title</th>
            <th>Debit</th>
            <th>Credit</th>
        </tr>
    </table>
</div>

<table style="font-size:11px; position:relative; width:80%; height:6mm; top:8mm; color:#222;">