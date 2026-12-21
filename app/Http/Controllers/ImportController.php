<?php

namespace App\Http\Controllers;

use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function __construct(private ExcelImportService $importService)
    {
        //
    }

    public function index(): View
    {
        return view('import.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:10240', // Maksimal 10 MB
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
                        $fail('Format file harus berupa file Excel (.xlsx) atau CSV (.csv).');
                    }
                },
            ],
        ], [
            'file.required' => 'Silakan pilih file Excel atau CSV terlebih dahulu.',
            'file.max' => 'Ukuran file tidak boleh melebihi 10 MB.',
        ]);

        $result = $this->importService->import($request->file('file'));

        if (! $result['success'] && empty($result['imported_dvrs'])) {
            $msg = 'Gagal mengimpor data. ' . implode(' ', $result['errors']);
            return back()->with('error', $msg);
        }

        $summary = sprintf(
            'Berhasil mengimpor data! Terproses: %d Unit, %d DVR, dan %d Kamera CCTV.',
            $result['imported_units'],
            $result['imported_dvrs'],
            $result['imported_cameras']
        );

        if (! empty($result['errors'])) {
            $summary .= ' (Terdapat catatan pada beberapa baris: ' . implode('; ', array_slice($result['errors'], 0, 5)) . ')';
        }

        return redirect()->route('admin.dvrs.index')->with('success', $summary);
    }

    public function template(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));

        if ($format === 'csv') {
            $csvContent = $this->importService->generateTemplateCsv();

            return response($csvContent, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template_cctv_ptpn4.csv"',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
        }

        $storageDir = storage_path('app/templates');
        if (! is_dir($storageDir)) {
            mkdir($storageDir, 0777, true);
        }
        $tempFile = $storageDir . DIRECTORY_SEPARATOR . 'template_cctv_ptpn4_' . uniqid() . '.xlsx';
        $this->importService->generateTemplateXlsx($tempFile);

        return response()->download($tempFile, 'template_cctv_ptpn4.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
