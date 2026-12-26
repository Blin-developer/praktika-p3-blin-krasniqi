<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    public function store(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        $contact = DB::transaction(function () use ($client, $validated) {
            $isPrimary = (bool) ($validated['is_primary'] ?? false);

            if ($isPrimary || $client->contacts()->count() === 0) {
                $client->contacts()->update(['is_primary' => false]);
                $isPrimary = true;
            }

            return $client->contacts()->create([
                'name' => $validated['name'],
                'role' => $validated['role'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'is_primary' => $isPrimary,
            ]);
        });

        return response()->json(['contact' => $contact], 201);
    }

    public function update(Request $request, Client $client, Contact $contact): JsonResponse
    {
        abort_if($contact->client_id !== $client->id, 404);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($client, $contact, $validated) {
            if (! empty($validated['is_primary'])) {
                $client->contacts()->where('id', '!=', $contact->id)->update(['is_primary' => false]);
            }

            $contact->update($validated);
        });

        return response()->json(['contact' => $contact->fresh()]);
    }

    public function destroy(Client $client, Contact $contact): JsonResponse
    {
        abort_if($contact->client_id !== $client->id, 404);

        $contact->delete();

        return response()->json(['message' => 'Contact deleted successfully.']);
    }
}
