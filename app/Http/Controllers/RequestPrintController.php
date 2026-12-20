<?php

namespace App\Http\Controllers;

use App\Models\PesticideRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RequestPrintController extends Controller
{
    public function __invoke(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorize('view', $pesticideRequest);

        $pesticideRequest->load('user', 'commodity', 'optTarget', 'details.pesticide.category', 'approver');

        return response()->view('print.request', [
            'requestModel' => $pesticideRequest,
        ]);
    }
}
