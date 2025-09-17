</table>

@include('Finance.components.page-footer', [
    'footer_details' => [
        'print_name' => $header->print_name,
        'covered_period' => date('F d, Y'),
        'draft' => false,
    ],
])


<div style="page-break-after: always;"></div>

<table style="width:100%;">
    <tr>
        <td colspan="2" class="header-title">{{ strtoupper($header->memoType) }} MEMO LEDGER</td>
    </tr>
    <tr>
        <td colspan="2"><img src="eg.png" height="50" /></td>
    </tr>
    <tr>
        <td style="width:75%">
            <div class="branch-info">{{ trim($header->branch->BusName) }}</div>
            <div style="text-transform:uppercase;">{{ trim($header->branch->BrAddress) }}</div>
        </td>
        <td><b>NO. {{ trim($header->dmcm_no) }}</b></td>
    </tr>
</table>

@include('Treasury.PrintingForms.DebitCreditMemo.components.dmcm-ledger-header')

<table style="font-size:11px;" width="100%">
