<?php

namespace App\Http\Controllers;

use App\Models\QuoteDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class QuoteDocumentController extends Controller
{
    public function show(QuoteDocument $document)
    {
        Gate::authorize('view', $document);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->filename, [
            'Content-Type' => $document->mime_type,
        ], 'inline');
    }

    public function download(QuoteDocument $document)
    {
        Gate::authorize('view', $document);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->filename, [
            'Content-Type' => $document->mime_type,
        ]);
    }
}
