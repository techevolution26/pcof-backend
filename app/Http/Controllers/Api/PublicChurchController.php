<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Church;
use Illuminate\Http\Request;

class PublicChurchController extends Controller
{
    public function index(Request $r)
    {
        $q = Church::query()->select(['id', 'name', 'slug']);
        if ($r->q) {
            $q->where('name', 'like', "%{$r->q}%");
        }
        $limit = (int) $r->get('limit', 20);

        return $q->orderBy('name')->limit($limit)->get();
    }

    public function show($id)
    {
        return Church::select(['id', 'name', 'slug', 'branch', 'address'])->findOrFail($id);
    }
}
