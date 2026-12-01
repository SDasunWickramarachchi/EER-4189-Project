<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortfolioController extends Controller
{
    // 1. Display all published portfolio items
    public function index()
    {
        $portfolios = PortfolioItem::where('status', 'published')->get();

        return response()->json([
            'data' => $portfolios
        ]);
    }

    // Admin: list ALL portfolio items (draft and published)
    public function adminIndex()
    {
        return response()->json([
            'data' => PortfolioItem::orderBy('created_at', 'desc')->get()
        ]);
    }

    // 2. Create a portfolio item
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|string|max:100',
            'client_name' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'cover_image' => 'nullable|string|max:2048',
            'project_date' => 'nullable|date',
            'is_featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:draft,published',
        ]);

        // If the admin does not choose a status, the item is shown on the website
        $validated['status'] = $validated['status'] ?? 'published';
        $validated['is_featured'] = $validated['is_featured'] ?? false;

        $portfolio = PortfolioItem::create($validated);

        return response()->json([
            'message' => 'Portfolio item created successfully.',
            'data' => $portfolio
        ], 201);
    }

    // 3. Display one portfolio item
    public function show(string $id)
    {
        $portfolio = PortfolioItem::where('status', 'published')
            ->findOrFail($id);

        return response()->json([
            'data' => $portfolio
        ]);
    }

    // 4. Update an existing portfolio item
    public function update(Request $request, string $id)
    {
        $portfolio = PortfolioItem::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'category' => 'sometimes|required|string|max:100',
            'client_name' => 'sometimes|nullable|string|max:255',
            'location' => 'sometimes|nullable|string|max:255',
            'cover_image' => 'sometimes|nullable|string|max:2048',
            'project_date' => 'sometimes|nullable|date',
            'is_featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:draft,published',
        ]);

        $portfolio->update($validated);

        return response()->json([
            'message' => 'Portfolio item updated successfully.',
            'data' => $portfolio
        ]);
    }

    // 5. Delete a portfolio item
    public function destroy(string $id)
    {
        $portfolio = PortfolioItem::findOrFail($id);

        // Remove this item's uploaded photos from the disk too
        Storage::disk('public')->deleteDirectory('portfolio/' . $portfolio->getKey());

        $portfolio->delete();

        return response()->json([
            'message' => 'Portfolio item deleted successfully.'
        ]);
    }
}