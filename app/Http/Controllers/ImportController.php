<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImportRequest;
use App\Jobs\ImportCustomers;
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
                ->get(['id', 'original_name', 'status', 'total_rows', 'processed_rows', 'failed_rows', 'error_message', 'row_errors']),
        ]);
    }

    public function store(StoreImportRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        $import = Import::create([
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $file->store('imports'),
            'status' => 'pending',
        ]);

        ImportCustomers::dispatch($import);

        return to_route('imports.index');
    }
}
