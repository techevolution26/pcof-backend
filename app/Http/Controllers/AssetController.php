<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $q = Asset::query()->with('church');

        if ($request->has('church_id')) {
            $q->where('church_id', $request->church_id);
        }
        if ($request->has('q')) {
            $q->where('name', 'like', '%'.$request->q.'%');
        }

        return $q->orderByDesc('created_at')->paginate(20);
    }

    public function store(Request $request)
    {
        $this->authorizeAction($request);

        $data = $request->validate([
            'church_id' => 'nullable|exists:churches,id',
            'name' => 'required|string|max:190',
            'description' => 'nullable|string',
            'asset_tag' => 'nullable|string|unique:assets,asset_tag',
            'location' => 'nullable|string|max:190',
            'file' => 'nullable|file|max:10240', // 10MB
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('assets', 'public');
            $data['file_path'] = $path;
        }

        // generate asset tag if missing
        if (empty($data['asset_tag'])) {
            $data['asset_tag'] = strtoupper('A'.Str::random(6));
        }

        $asset = Asset::create($data);

        return response()->json($asset, 201);
    }

    public function show($id)
    {
        return Asset::with('church')->findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAction($request);

        $asset = Asset::findOrFail($id);

        $data = $request->validate([
            'church_id' => 'nullable|exists:churches,id',
            'name' => 'sometimes|string|max:190',
            'description' => 'nullable|string',
            'asset_tag' => 'nullable|string|unique:assets,asset_tag,'.$asset->id,
            'location' => 'nullable|string|max:190',
            'file' => 'nullable|file|max:10240',
        ]);

        if ($request->hasFile('file')) {
            // delete old file if present
            if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
                Storage::disk('public')->delete($asset->file_path);
            }
            $data['file_path'] = $request->file('file')->store('assets', 'public');
        }

        $asset->update($data);

        return response()->json($asset);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAction($request);

        $asset = Asset::findOrFail($id);

        // optionally delete file (soft delete table remains)
        if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
            Storage::disk('public')->delete($asset->file_path);
        }

        $asset->delete();

        return response()->json(['message' => 'deleted']);
    }

    protected function authorizeAction(Request $request)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'church_admin'])) {
            abort(403, 'Forbidden');
        }
    }
}
