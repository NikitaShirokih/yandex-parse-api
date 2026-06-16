<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalController extends Controller
{
    public function storeReviews(Request $request, Organization $organization): JsonResponse
    {
        $token = config("app.internal_token");
        abort_if($request->header("X-Internal-Token") !== $token, 403);

        $data = $request->validate([
            "reviews"                => "required|array",
            "reviews.*.author_name"  => "required|string|max:255",
            "reviews.*.rating"       => "nullable|numeric|min:1|max:5",
            "reviews.*.text"         => "nullable|string",
            "reviews.*.published_at" => "nullable|date",
            "reviews.*.source"       => "required|string",
        ]);

        $created = 0;
        foreach ($data["reviews"] as $item) {
            try {
                Review::updateOrCreate(
                    [
                        "organization_id" => $organization->id,
                        "author_name"     => $item["author_name"],
                        "published_at"    => $item["published_at"] ?? null,
                    ],
                    [
                        "rating" => $item["rating"],
                        "text"   => $item["text"] ?? null,
                        "source" => $item["source"],
                    ]
                );
                $created++;
            } catch (UniqueConstraintViolationException $e) {
                // дубликат — пропускаем молча
            }
        }

        $organization->update([
            "reviews_count" => $organization->reviews()->count(),
            "rating"        => $organization->reviews()->avg("rating"),
            "parsed_at"     => now(),
        ]);

        return response()->json(["saved" => $created]);
    }
}
