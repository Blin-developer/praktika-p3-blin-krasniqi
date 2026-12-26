<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Communication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunicationController extends Controller
{
    public function store(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['phone', 'email', 'meeting', 'note'])],
            'communicated_at' => ['nullable', 'date'],
            'summary' => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $communication = $client->communications()->create([
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'communicated_at' => $validated['communicated_at'] ?? now('UTC'),
            'summary' => $validated['summary'],
            'is_internal' => (bool) ($validated['is_internal'] ?? false),
        ]);

        return response()->json([
            'communication' => $communication->load('author:id,name'),
        ], 201);
    }

    public function destroy(Client $client, Communication $communication): JsonResponse
    {
        abort_if($communication->client_id !== $client->id, 404);

        $communication->delete();

        return response()->json(['message' => 'Communication entry deleted.']);
    }
}
