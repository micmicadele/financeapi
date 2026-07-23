<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use App\Http\Controllers\Controller;
use App\Services\Finance\AccountsReceivable\CRJ\CRJExcelDataBuilder;
use App\Services\Finance\AccountsReceivable\CRJ\CRJExcelSheetBuilder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class CRJExcelCtrl extends Controller
{
    private const CRYPT_BRANCHES = ['002', '004', '011'];

    public function __construct(
        private readonly CRJExcelDataBuilder $dataBuilder,
        private readonly CRJExcelSheetBuilder $sheetBuilder,
    ) {}

    public function download(Request $request): Response
    {
        set_time_limit(0);
        ini_set('memory_limit', '4G');

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date',
            'end_period'   => 'required|date',
        ]);

        $companyCode = trim($validated['company_code']);
        $brcode      = trim($validated['brcode']);
        $date1       = $validated['start_period'];
        $date2       = $validated['end_period'];

        $printDefs = $this->getPrintDefs($brcode);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $sheetIndex = 0;
        foreach ($printDefs as $printType => $sheetLabel) {
            $viewData = $this->dataBuilder->getViewData($brcode, $companyCode, $printType, $date1, $date2);

            if ($viewData === null) {
                continue;
            }

            $sheet = $spreadsheet->createSheet($sheetIndex);
            $sheet->setTitle($sheetLabel);
            $this->sheetBuilder->write($sheet, $viewData, $printType);
            $sheetIndex++;
        }

        if ($sheetIndex === 0) {
            return response()->json(['message' => 'No data found for the selected period.'], 404);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'CRJ_' . $brcode . '_' . date('Y-m', strtotime($date1)) . '.xlsx';

        return response()->stream(
            function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            },
            200,
            [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control'       => 'max-age=0',
            ]
        );
    }

    private function getPrintDefs(string $brcode): array
    {
        if (in_array($brcode, self::CRYPT_BRANCHES, true)) {
            return [
                'crjprint1'        => 'CRJ 1',
                'crjprint2'        => 'CRJ 2',
                'crjprint11'       => 'CRJ 11',
                'crjprint1_expand' => 'CRJ Expansion',
            ];
        }

        return [
            'crjprint1'          => 'CRJ 1',
            'crjprint2'          => 'CRJ 2',
            'crjprint11_09182018' => 'CRJ 11',
        ];
    }
}
