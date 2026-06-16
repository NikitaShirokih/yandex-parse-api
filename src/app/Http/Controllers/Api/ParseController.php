<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParseController extends Controller
{
    public function dispatch(Request $request, Organization $organization): JsonResponse
    {
        abort_if($organization->user_id !== $request->user()->id, 403);

        $this->pushToRedis($organization);

        return response()->json(["message" => "Задача поставлена в очередь"]);
    }

    public function internalDispatch(Request $request, Organization $organization): JsonResponse
    {
        $this->pushToRedis($organization);

        return response()->json(["message" => "Задача поставлена в очередь"]);
    }

    private function pushToRedis(Organization $organization): void
    {
        $redis = new \Redis();
        $redis->connect("redis", 6379);
        $redis->auth("redissecret");
        $redis->lPush("yandex-reviews-database-parse_jobs", json_encode([
            "organization_id" => $organization->id,
            "yandex_url"      => $organization->yandex_url,
        ]));
    }
}
