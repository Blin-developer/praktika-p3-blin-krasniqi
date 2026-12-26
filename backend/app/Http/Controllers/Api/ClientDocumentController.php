<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientDocumentController extends Controller
{
    public function store(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'is_visible_to_client' => ['sometimes', 'boolean'],
            'file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,doc,docx,xlsx,txt', 'max:10240'],
        ]);

        $file = $request->file('file');
        $storedPath = $file->store("clients/{$client->id}", 'local');

        $document = $client->documents()->create([
            'uploaded_by' => $request->user()->id,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'file_path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'is_visible_to_client' => (bool) ($validated['is_visible_to_client'] ?? false),
        ]);

        return response()->json([
            'document' => $document->load('uploader:id,name'),
        ], 201);
    }

    public function download(Request $request, Client $client, ClientDocument $document): StreamedResponse
    {
        abort_if($document->client_id !== $client->id, 404);

        $user = $request->user()->loadMissing('roles');
        if ($user->hasRole(Role::CLIENT)) {
            $ownsClient = $client->user_id === $user->id;
            abort_if(! $ownsClient || ! $document->is_visible_to_client, 403, 'Forbidden.');
        }

        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'File not found.');

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Client $client, ClientDocument $document): JsonResponse
    {
        abort_if($document->client_id !== $client->id, 404);

        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();

        return response()->json(['message' => 'Document deleted successfully.']);
    }
}
