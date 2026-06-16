<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = Organization::query()
            ->where("user_id", $request->user()->id)
            ->when($request->search, fn($q) => $q->where("name", "like", "%{$request->search}%"))
            ->paginate(20);

        return response()->json($organizations);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        abort_if($organization->user_id !== $request->user()->id, 403);
        return response()->json($organization);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            "name"       => "required|string|max:255",
            "yandex_url" => "required|url|unique:organizations,yandex_url",
        ]);

        $organization = Organization::create([
            ...$data,
            "user_id" => $request->user()->id,
        ]);

        return response()->json($organization, 201);
    }

    public function update(Request $request, Organization $organization): JsonResponse
    {
        abort_if($organization->user_id !== $request->user()->id, 403);

        $data = $request->validate([
            "name"       => "sometimes|string|max:255",
            "yandex_url" => "sometimes|url|unique:organizations,yandex_url," . $organization->id,
        ]);

        $organization->update($data);
        return response()->json($organization);
    }

    public function destroy(Request $request, Organization $organization): JsonResponse
    {
        abort_if($organization->user_id !== $request->user()->id, 403);
        $organization->delete();
        return response()->json(null, 204);
    }
}
