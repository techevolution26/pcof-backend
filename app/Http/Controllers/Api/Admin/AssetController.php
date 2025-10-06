<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssetController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $r)
    {
        $this->authorize('viewAny', Asset::class);

        $q = Asset::with('church');

        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }
        if ($r->q) {
            $q->where('name', 'like', "%{$r->q}%");
        }

        $page = $q->latest()->paginate(20);

        // attach file_url to each item for frontend convenience
        $page->getCollection()->transform(function ($asset) {
            $asset->file_url = $asset->file_path ? Storage::url($asset->file_path) : null;

            return $asset;
        });

        return response()->json($page);
    }

    public function store(Request $r)
    {
        $this->authorize('create', Asset::class);

        $data = $r->validate([
            'church_id' => ['nullable', 'exists:churches,id'],
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'asset_tag' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:191'],
            'file' => ['nullable', 'file', 'max:10240'], // 10MB
        ]);

        $path = null;
        if ($r->hasFile('file')) {
            $file = $r->file('file');
            $path = $file->store('assets', 'public');
            $data['file_path'] = $path;
        }

        $asset = Asset::create(array_merge($data, ['asset_tag' => $data['asset_tag'] ?? Str::upper('A'.substr(sha1(time()), 0, 7))]));

        // add file_url and load relationships
        $asset->file_url = $asset->file_path ? Storage::url($asset->file_path) : null;
        $asset->load('church');

        return response()->json($asset, 201);
    }

    public function show($id)
    {
        $asset = Asset::with('church')->findOrFail($id);
        $this->authorize('view', $asset);
        $asset->file_url = $asset->file_path ? Storage::url($asset->file_path) : null;

        return response()->json($asset);
    }

    public function update(Request $r, $id)
    {
        $asset = Asset::findOrFail($id);
        $this->authorize('update', $asset);

        $data = $r->validate([
            'name' => ['sometimes', 'string'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string'],
            'asset_tag' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:10240'],
        ]);

        if ($r->hasFile('file')) {
            if ($asset->file_path) {
                Storage::disk('public')->delete($asset->file_path);
            }
            $data['file_path'] = $r->file('file')->store('assets', 'public');
        }

        $asset->update($data);

        $asset->file_url = $asset->file_path ? Storage::url($asset->file_path) : null;
        $asset->load('church');

        return response()->json($asset);
    }
}
