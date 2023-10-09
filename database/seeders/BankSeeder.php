<?php

namespace Database\Seeders;

use App\Models\BankList;
use Illuminate\Database\Seeder;

class BankSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $bankList = [
            ["Bank of the Philippine Islands", "BPI"],
            ["CityState Savings Bank", "CSBI"],
            ["Metropolitan Bank and Trust Company", "MBTC"],
            ["Philippine National Bank", "PNB"],
            ["Bank of Commerce", "BOC"],
            ["BDO Unibank Inc", "BDO"],
            ["Rizal Commercial Banking Corporation", "RCBC"],
            ["Philippine Savings Bank", "PSBank"],
            ["Land Bank of the Philippines", "LBP"],
            ["Security Bank Corporation", "SBC"],
            ["China Banking Corporation", "CBC"],
            ["Union Bank of the Philippines", "UBP"],
            ["Development Bank of the Philippines", "DBP"],
            ["Asia United Bank Corporation", "AUB"],
            ["Philippine Bank of Commerce", "PBCOM"],
            ["United Coconut Planters Bank", "UCPB"],
            ["East West Banking Corporation", "EWBC"],
            ["Philippine Veterans Bank", "PVB"],
            ["Robinson Bank Corporation", "RBC"],
            ["Standard Charter Bank", "SCB"],
            ["Sterling Bank of Asia", "SBA"],
            ["Planbank", "PB"],
            // Add more banks here...
        ];

        foreach ($bankList as $bank) {
            BankList::create([
                'bankname' => $bank[0],
                'bankinitial' => $bank[1],
            ]);
        }

    }
}