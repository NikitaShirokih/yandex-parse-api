<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        abort_if($organization->user_id !== $request->user()->id, 403);

        $reviews = $organization->reviews()
            ->orderBy("published_at", "desc")
            ->paginate(50);

        return response()->json($reviews);
    }
}
