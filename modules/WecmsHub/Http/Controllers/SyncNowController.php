<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\WecmsHub\Support\HubClient;
use Modules\WecmsHub\Support\HubSso;
use Throwable;

/** Usługa weCMS prosi o synchronizację teraz (np. po zmianie danych wersji demo). Link podpisany, jednorazowy. */
class SyncNowController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = HubSso::verify((string) $request->query('t', ''), $request->getHost());
        abort_if($data === null || $data['act'] !== 'sync', 403);

        try {
            HubClient::sync();
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 502);
        }

        return response()->json(['ok' => true]);
    }
}
