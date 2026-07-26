<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\BackupExporter;
use Illuminate\Http\JsonResponse;

class ExportController extends Controller
{
    public function __invoke(BackupExporter $exporter): JsonResponse
    {
        return response()->json($exporter->export());
    }
}
