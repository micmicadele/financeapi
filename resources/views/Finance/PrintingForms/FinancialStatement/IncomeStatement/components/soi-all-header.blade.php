<header>
    @include('Finance.PrintingForms.FinancialStatement.IncomeStatement.components.soi-header')

    <table class="w-full border-spacing-none border my-xs text-sm">
        <tr>
            <th class="border" width="20%" colspan="2" rowspan="3">PARTICULARS</th>
            <th class="border" colspan="4">THIS MONTH</th>
            <th class="border" colspan="4">YEAR TO DATE</th>
            <th class="border" colspan="2">{{ $header->previousyear }} ACTUAL</th>
        </tr>
        <tr>
            <th class="border" rowspan="2" width="8%">BUDGET</th>
            <th class="border" rowspan="2" width="8%">ACTUAL</th>
            <th class="border" colspan="2">VARIANCE</th>
            <th class="border" rowspan="2" width="8%">BUDGET</th>
            <th class="border" rowspan="2" width="8%">ACTUAL</th>
            <th class="border" colspan="2">VARIANCE</th>
            <th class="border" rowspan="2" width="8%">THIS MONTH</th>
            <th class="border" rowspan="2" width="8%">AS OF {{ $header->currentmonth }}</th>
        </tr>
        <tr>
            <th class="border" width="8%">AMOUNT</th>
            <th class="border" width="8%">PERCENTAGE</th>
            <th class="border" width="8%">AMOUNT</th>
            <th class="border" width="8%">PERCENTAGE</th>
        </tr>
    </table>
</header>
