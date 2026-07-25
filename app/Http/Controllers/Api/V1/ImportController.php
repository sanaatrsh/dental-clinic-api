<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportBackupRequest;
use App\Services\BackupImporter;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    public function __invoke(ImportBackupRequest $request, BackupImporter $importer): JsonResponse
    {
        if ($request->hasFile('file')) {
            $contents = $request->file('file')->get();
            $backup = json_decode($contents, true);
        } else {
            $backup = $request->validated('data');
        }

        if (! is_array($backup)) {
            return response()->json([
                'message' => 'ملف النسخة الاحتياطية غير صالح (JSON غير صحيح).',
            ], 422);
        }

        $counts = $importer->import($backup);

        return response()->json([
            'message' => 'تم استيراد النسخة الاحتياطية بنجاح.',
            'imported' => $counts,
        ]);
    }
}
