<table class="table-container">
    @include('Finance.Gardens.PrintingForms.CRM.components.crm3-header')

    <tbody>
        <tr>
            <td colspan="16" class="pa-xs"><u>{{ $title }}</u></td>
        </tr>

        @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.table-body', [
            'data' => $data,
            'fortotal' => 0,
        ])
        <tr>
            <td colspan="2"></td>
            <td colspan="14" style="border-top: double 3px black; line-height: 1px;">
                &nbsp;
            </td>
        </tr>
        @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.table-body', [
            'data' => $total,
            'fortotal' => 1,
        ])
    </tbody>
</table>
