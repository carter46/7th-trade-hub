<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Modules\Wallet\Payments\Kora\KoraWebhookProcessor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class KoraWebhookController extends Controller
{
    public function __invoke(Request $request, KoraWebhookProcessor $processor): Response
    {
        $processor->receive(
            $request->getContent(),
            $request->header('x-korapay-signature'),
            $request->ip(),
        );

        return response('ok', 200);
    }
}
