<?php

namespace App\Http\Controllers;

use App\Domain\Document\Cnpj;
use App\Services\CnpjLookup;
use App\Services\CnpjLookupUnavailable;
use Illuminate\Http\JsonResponse;

class CnpjController extends Controller
{
    public function show(string $cnpj, CnpjLookup $lookup): JsonResponse
    {
        if (! Cnpj::isValid($cnpj)) {
            return response()->json(['message' => __('The CNPJ is not valid.')], 422);
        }

        try {
            $company = $lookup->find($cnpj);
        } catch (CnpjLookupUnavailable $e) {
            return response()->json(['message' => __($e->getMessage()).' '.__('Fill in the details manually.')], 503);
        }

        if ($company === null) {
            return response()->json(['message' => __('CNPJ not found in the federal registry.')], 404);
        }

        return response()->json($company);
    }
}
