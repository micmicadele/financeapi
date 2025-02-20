<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DefaultsCtrl extends Controller
{
    //
    public function defaultOperatingDisbursementAccts()
    {

        return array(
            array(
                "group" => "Advertising",
                "acctcode" => array('1000 330', '1100 330', '600 370', '700 370', '901 330', '902 330', '903 330', '904 330', '905 380', '906 330', '907 330')
            ),
            array(
                "group" => "Basic Commission on Cash Sale",
                "acctcode" => array('501 110-01')
            ),
            array(
                "group" => "Basic Commission on Installment Sale",
                "acctcode" => array('501 110-02')
            ),
            array(
                "group" => "Bonus Commission",
                "acctcode" => array('501 120')
            ),
            array(
                "group" => "Collection Expenses",
                "acctcode" => array('502 260', '901 43')
            ),
            array(
                "group" => "Collector's Gas and Oil Allowance",
                "acctcode" => array('502 180')
            ),
            array(
                "group" => "Collector's Repair and Maintenance Allowance",
                "acctcode" => array('502 230')
            ),
            array(
                "group" => "Communication Expense",
                "acctcode" => array('1000 200', '1100 200', '600 210', '700 210', '800 230', '901 200', '902 200', '903 200', '904 200', '905 200', '906 200', '907 200')
            ),
            array(
                "group" => "Donations and Contributions",
                "acctcode" => array('1000 240', '1100 240', '600 250', '700 250', '800 470', '901 240', '902 240', '903 240', '904 240', '905 240', '906 240', '907 240')
            ),
            array(
                "group" => "Employee's Incentive",
                "acctcode" => array('501 150', '501 160', '902 420', '902 430', '903 430')
            ),
            array(
                "group" => "Gasoline and Oil",
                "acctcode" => array('1000 210', '1100 210', '503 190', '600 230', '700 230', '800 180', '901 180', '902 210', '903 210', '904 210', '905 210', '906 210', '907 210')
            ),
            array(
                "group" => "Grave Digging",
                "acctcode" => array('503 320')
            ),
            array(
                "group" => "Insurance Expense",
                "acctcode" => array('1000 250', '1100 250', '600 260', '700 260', '800 260', '901 250', '902 250', '903 250', '904 250', '905 250', '906 250', '907 250')
            ),
            array(
                "group" => "Interment Amenities",
                "acctcode" => array('503 430')
            ),
            array(
                "group" => "Legal and Professional",
                "acctcode" => array('1000 260', '1100 260', '600 270', '700 270', '901 260', '902 260', '903 260', '904 260', '905 260', '906 260', '907 260')
            ),
            array(
                "group" => "Lights and Water",
                "acctcode" => array('1000 230', '1100 230', '600 240', '700 240', '800 250', '901 230', '902 230', '903 230', '904 230', '905 230', '906 230', '907 230')
            ),
            array(
                "group" => "Management Fee",
                "acctcode" => array('700 540')
            ),
            array(
                "group" => "Marble Engraving",
                "acctcode" => array('503 330')
            ),
            array(
                "group" => "Medical and Dental",
                "acctcode" => array('1000 270', '1100 270', '600 280', '700 280', '800 270', '901 270', '902 270', '903 270', '904 270', '905 270', '906 270', '907 270')
            ),
            array(
                "group" => "Meetings and Conferences",
                "acctcode" => array('1000 340', '1100 340', '503 210', '600 400', '700 410', '800 370', '901 340', '902 340', '903 340', '904 350', '905 340', '906 340', '907 340')
            ),
            array(
                "group" => "Miscellaneous Expenses",
                "acctcode" => array('1000 410', '1100 400', '501 170', '502 250', '503 440', '600 460', '700 520', '800 460', '901 410', '902 440', '903 420', '904 410', '905 410', '906 410', '907 410')
            ),
            array(
                "group" => "MKTG. Trainings, Seminar and Meetings",
                "acctcode" => array('600 180,902 340')
            ),
            array(
                "group" => "November 1st Affair",
                "acctcode" => array('800 360')
            ),
            array(
                "group" => "Overriding Commission",
                "acctcode" => array('501 110-03', '501 110-04', '501 110-05')
            ),
            array(
                "group" => "Postage and Messengerial",
                "acctcode" => array('1000 290', '1100 290', '502 200', '600 360', '700 360', '800 330', '901 290', '902 290', '903 290', '904 320', '905 290', '906 290', '907 290')
            ),
            array(
                "group" => "Rebates and Discounts",
                "acctcode" => array('502 210')
            ),
            array(
                "group" => "Recreational Activities",
                "acctcode" => array('1000 390', '1100 390', '503 360', '600 390', '700 390', '800 390', '901 390', '902 400', '903 390', '904 340', '905 390', '906 390', '907 390')
            ),
            array(
                "group" => "Referral Fee - Chapel Rental",
                "acctcode" => array('501 200')
            ),
            array(
                "group" => "Repairs and Maintenance",
                "acctcode" => array('1000 300', '1100 300', '503 250', '600 300', '700 300', '800 300', '901 300', '902 300', '903 300', '904 290', '905 300', '906 300', '907 300')
            ),
            array(
                "group" => "Representation and Entertainment",
                "acctcode" => array('1000 280', '1100 280', '503 200', '600 290', '700 290', '800 280', '901 280', '902 280', '903 280', '904 280', '905 280', '906 280', '907 280')
            ),
            array(
                "group" => "Security Services",
                "acctcode" => array('1000 420', '1100 410', '700 380', '800 380', '903 380')
            ),
            array(
                "group" => "Special Awards and Prizes",
                "acctcode" => array('501 140', '902 410')
            ),
            array(
                "group" => "Staff Benefits",
                "acctcode" => array('1000 130', '1100 130', '502 130', '503 130', '600 130', '700 130', '800 130', '901 130', '902 130', '903 130', '904 130', '905 130', '906 130', '907 130')
            ),
            array(
                "group" => "Taxes and Licenses",
                "acctcode" => array('700 320', '901 420')
            ),
            array(
                "group" => "Travel and Transportation",
                "acctcode" => array('1000 220', '1100 220', '502 220', '503 220', '600 220', '700 220', '800 220', '901 220', '902 220', '903 220', '904 220', '905 220', '906 220', '907 220')
            ),
            array(
                "group" => "Vault Fabrication",
                "acctcode" => array('503 310')
            )
        );
    }
}
