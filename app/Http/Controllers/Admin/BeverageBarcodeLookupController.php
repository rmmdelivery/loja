<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BeverageBarcodeLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BeverageBarcodeLookupController extends Controller
{
    public function __invoke(Request $request, BeverageBarcodeLookupService $service): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'min:8', 'max:32'],
        ]);

        $product = $service->lookup($data['barcode']);

        if ($product === null) {
            return response()->json([
                'message' => 'Bebida não encontrada para este código de barras.',
            ], 404);
        }

        return response()->json($product);
    }
}
