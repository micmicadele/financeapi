<header>
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-header')

    <table class="border-spacing-none border my-xs" style="font-size: 12px; width: 70%;">
        <tr>
            <th class="border" width="40%" rowspan="2">PARTICULARS</th>
            <th class="border" colspan="2">THIS MONTH</th>
            <th class="border" colspan="2">YEAR TO DATE</th>
        </tr>
        <tr>
            <th class="border" width="15%">ACTUAL</th>
            <th class="border" width="15%">PERCENTAGE</th>
            <th class="border" width="15%">ACTUAL</th>
            <th class="border" width="15%">PERCENTAGE</th>
        </tr>
    </table>
</header>
