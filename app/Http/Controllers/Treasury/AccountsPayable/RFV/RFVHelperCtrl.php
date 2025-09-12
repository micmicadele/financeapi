<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\RFV;

use App\Http\Controllers\Controller;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\PIS\Employee;
use Illuminate\Http\Request;

class RFVHelperCtrl extends Controller
{
    public function getSignatories($BrCode, $rfv_number = null)
    {
        $signatories = [
            'preparedBy' => ['name' => '', 'position' => ''],
            'checkedBy' => ['name' => '', 'position' => ''],
            'auditedBy' => ['name' => '', 'position' => ''],
            'approvedBy' => ['name' => '', 'position' => ''],
        ];

        $query = RFVHead::select(
            'preparedby',
            'preparedpos',
            'checkedby',
            'checkedpos',
            'auditedby',
            'auditedpos',
            'approvedby',
            'approvedpos'
        )->where('brcode', $BrCode);

        if ($rfv_number) {
            $query->where('rfvnum', $rfv_number);
        }

        $data = $query->orderBy('rfvdate', 'desc')->first();

        if (!$data) {
            return $signatories; // no data found
        }

        // Fix encoding issues before exploding
        foreach (['preparedby', 'checkedby', 'auditedby', 'approvedby'] as $field) {
            $data->$field = str_replace('ï¿½', 'Ñ', $data->$field);
        }

        $new_data = [
            'prepared' => [
                'name' => explode('|', $data->preparedby ?? ''),
                'pos' => explode('|', $data->preparedpos ?? ''),
            ],
            'checked' => [
                'name' => explode('|', $data->checkedby ?? ''),
                'pos' => explode('|', $data->checkedpos ?? ''),
            ],
            'approved' => [
                'name' => explode('|', $data->approvedby ?? ''),
                'pos' => explode('|', $data->approvedpos ?? ''),
            ],
            'audited' => [
                'name' => explode('|', $data->auditedby ?? ''),
                'pos' => explode('|', $data->auditedpos ?? ''),
            ],
        ];


        foreach ($new_data as $key => &$item) {
            $empId = isset($item['name'][0]) ? trim($item['name'][0]) : '';
            $position = isset($item['pos'][0]) ? trim($item['pos'][0]) : '';

            // Fetch employee record if empId exists
            $employee = $empId ? $this->getEmployeeName($empId) : null;

            // Assign safely
            $item['name'] = $employee ? $employee->name : $empId ?? '';
            $item['position'] = $employee ? $employee->position : $position ?? '';
        }


        $signatories = [
            'preparedBy' => [
                'name' => $new_data['prepared']['name'],
                'position' => $new_data['prepared']['position'],
            ],
            'checkedBy' => [
                'name' => $new_data['checked']['name'],
                'position' => $new_data['checked']['position'],
            ],
            'approvedBy' => [
                'name' => $new_data['approved']['name'],
                'position' => $new_data['approved']['position'],
            ],
            'auditedBy' => [
                'name' => $new_data['audited']['name'],
                'position' => $new_data['audited']['position'],
            ],
        ];

        return $signatories;
    }

    public function getEmployeeName($value)
    {

        if (is_null($value) || trim($value) === '') {
            return null;
        }

        $emp_details = Employee::selectRaw("
            RTRIM(Positn) as position,
            RTRIM(Fname) as fname,
            RTRIM(Lname) as lname,
            LEFT(RTRIM(Mname), 1) as minitial,
            EmpID as empid
        ")
            ->whereRaw("
            CONCAT(
                RTRIM(Fname), ' ',
                COALESCE(RTRIM(Mname), ''), ' ',
                RTRIM(Lname)
            ) = ?
        ", [$value])
            ->first();

        if ($emp_details) {
            $formattedName = $emp_details->fname
                . (!empty($emp_details->minitial) ? ' ' . $emp_details->minitial . '.' : '')
                . ' ' . $emp_details->lname;

            return (object) [
                'name' => $formattedName,
                'empid' => $emp_details->empid,
                'position' => $emp_details->position,
            ];
        }

        return null;
    }

}
