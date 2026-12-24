<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImportRequest;
use App\Models\Import;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImportController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('imports/index', [
            'imports' => Import::where('user_id', $request->user()->id)
                ->latest()
                ->limit(10)
                ->get(['id', 'original_name', 'status']),
        ]);
    }

    public function store(StoreImportRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        Import::create([
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $file->store('imports'),
            'status' => 'pending',
        ]);

        return to_route('imports.index');
    }
}
