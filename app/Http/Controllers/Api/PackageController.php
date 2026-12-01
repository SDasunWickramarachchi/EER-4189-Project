<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    // 1. Display all active packages
    public function index()
    {
        $packages = Package::where('status', 'active')->get();

        return response()->json([
            'data' => $packages
        ]);
    }

    // Admin: list ALL packages (active and inactive)
    public function adminIndex()
    {
        return response()->json([
            'data' => Package::orderBy('created_at', 'desc')->get()
        ]);
    }

    // 2. Create a new package
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'service_id' => 'nullable|string',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'duration' => 'nullable|string|max:100',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'image' => 'nullable|string|max:2048',
            'is_featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:active,inactive',
        ]);

        // If the admin does not choose a status, the package is shown on the website
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['is_featured'] = $validated['is_featured'] ?? false;

        $package = Package::create($validated);

        return response()->json([
            'message' => 'Package created successfully.',
            'data' => $package
        ], 201);
    }

    // 3. Display one package
    public function show(string $id)
    {
        $package = Package::where('status', 'active')
            ->findOrFail($id);

        return response()->json([
            'data' => $package
        ]);
    }

    // 4. Update an existing package
    public function update(Request $request, string $id)
    {
        $package = Package::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255',
            'service_id' => 'sometimes|nullable|string',
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'duration' => 'sometimes|nullable|string|max:100',
            'features' => 'sometimes|nullable|array',
            'features.*' => 'string|max:255',
            'image' => 'sometimes|nullable|string|max:2048',
            'is_featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:active,inactive',
        ]);

        $package->update($validated);

        return response()->json([
            'message' => 'Package updated successfully.',
            'data' => $package
        ]);
    }

    // 5. Delete a package
    public function destroy(string $id)
    {
        $package = Package::findOrFail($id);

        $package->delete();

        return response()->json([
            'message' => 'Package deleted successfully.'
        ]);
    }
}