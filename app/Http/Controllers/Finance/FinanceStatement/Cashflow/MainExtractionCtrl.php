<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\CRBArrayCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\CRJArrayCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\DVArrCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\JVArrCtrl;

class MainExtractionCtrl extends Controller
{
    //
    private DVArrCtrl $dv;
    private JVArrCtrl $jv;
    private CRBArrayCtrl $crb;
    private CRJArrayCtrl $crj;

    public function __construct()
    {
        $this->dv = new DVArrCtrl();
        $this->jv = new JVArrCtrl();
        $this->crb = new CRBArrayCtrl();
        $this->crj = new CRJArrayCtrl();
    }


    public function statementOfCashflow()
    {
        set_time_limit(0);

        $data = [];

        $params = (object) [
            'branch_code' => '011',
            'start_period' => '2024-06-01',
            'end_period' => '2024-12-01',
            'prev_start_period' => '2023-01-01',
            'prev_end_period' => '2023-12-31',
        ];

        $data['jv'][] = $this->jv->getData($params->branch_code, $params);
        $data['dv'][] = $this->dv->getData($params->branch_code, $params);
        $data['crb'][] = $this->crb->getData($params->branch_code, $params);
        $data['crj'][] = $this->crj->getData($params->branch_code, $params);

        return $data;
    }

    public function cashFlow()
    {
        set_time_limit(0);

        $data = [];

        $params = (object) [
            'branch_code' => '011',
            'start_period' => '2024-06-01',
            'end_period' => '2024-12-01',
            'prev_start_period' => '2023-01-01',
            'prev_end_period' => '2023-12-31',
        ];



        return $data;
    }
}
