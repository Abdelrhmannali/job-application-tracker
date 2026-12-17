<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReadinessController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::selectFromWriteConnection('SELECT 1');
        } catch (QueryException) {
            return response()->json(['status' => 'unavailable'], 503, ['Cache-Control' => 'no-store']);
        }

        return response()->json(['status' => 'ready'], 200, ['Cache-Control' => 'no-store']);
    }
}
