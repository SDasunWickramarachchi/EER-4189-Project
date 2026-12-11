<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    // 1. Display approved testimonials
    public function index()
    {
        // Public response: never expose the customer's email address
        $testimonials = Testimonial::where('status', 'approved')
            ->orderBy('created_at', 'desc')
            ->get(['customer_name', 'rating', 'message', 'created_at', 'source', 'author_url']);

        return response()->json([
            'data' => $testimonials
        ]);
    }

    // Admin: list testimonials, optional filter  ?status=pending|approved|rejected
    public function adminIndex(Request $request)
    {
        $query = Testimonial::query();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return response()->json([
            'data' => $query->orderBy('created_at', 'desc')->get()
        ]);
    }

    // 2. Customer submits a testimonial
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|max:2000',
        ]);

        // Every new customer review starts as pending
        $validated['status'] = 'pending';

        $testimonial = Testimonial::create($validated);

        return response()->json([
            'message' => 'Thank you! Your testimonial has been submitted for approval.',
        ], 201);
    }

    // Admin: add a testimonial by hand (for example a review a client sent by message).
    // The email is optional here, and the review is approved straight away unless the admin chooses otherwise.
    public function adminStore(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|max:2000',
            'status' => 'sometimes|in:pending,approved,rejected',
        ]);

        $validated['status'] = $validated['status'] ?? 'approved';

        $testimonial = Testimonial::create($validated);

        return response()->json([
            'message' => 'Testimonial added.',
            'data' => $testimonial
        ], 201);
    }

    // Admin: POST /api/admin/testimonials/import-google
    public function importGoogle()
    {
        try {
            $r = \App\Services\GoogleImporter::run();
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => "{$r['added']} new review(s) imported as Pending, {$r['skipped']} already there.", 'data' => $r]);
    }

    // 3. Display one approved testimonial
    public function show(string $id)
    {
        $testimonial = Testimonial::where('status', 'approved')
            ->findOrFail($id, ['customer_name', 'rating', 'message', 'created_at']);

        return response()->json([
            'data' => $testimonial
        ]);
    }

    // 4. Update a testimonial (administrator operation)
    public function update(Request $request, string $id)
    {
        $testimonial = Testimonial::findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'sometimes|required|string|max:255',
            'customer_email' => 'sometimes|nullable|email|max:255',
            'rating' => 'sometimes|required|integer|min:1|max:5',
            'message' => 'sometimes|required|string|max:2000',
            'status' => 'sometimes|in:pending,approved,rejected',
        ]);

        $testimonial->update($validated);

        return response()->json([
            'message' => 'Testimonial updated successfully.',
            'data' => $testimonial
        ]);
    }

    // 5. Delete a testimonial (administrator operation)
    public function destroy(string $id)
    {
        $testimonial = Testimonial::findOrFail($id);

        $testimonial->delete();

        return response()->json([
            'message' => 'Testimonial deleted successfully.'
        ]);
    }
}