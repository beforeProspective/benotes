<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

use App\Models\PublicShare;
use App\Models\Collection;
use Illuminate\Http\Response;

class PublicShareController extends Controller
{

    public function index(Request $request)
    {
        $this->validate($request, [
            'collection_id' => 'integer|nullable'
        ]);

        if (empty($request->collection_id)) {
            $shares = PublicShare::where('created_by', Auth::user()->id)->get();
        } else {
            $shares = PublicShare::where('created_by', Auth::user()->id)
                ->where('collection_id', $request->collection_id)
                ->get();
        }

        return response()->json(['data' => $shares], 200);
    }

    public function store(Request $request)
    {

        $this->validate($request, [
            'token' => 'required|string',
            'collection_id' => 'required|integer',
            'is_active' => 'required|boolean',
            'password' => 'nullable|string',
        ]);

        $collection = Collection::findOrFail($request->collection_id);
        $this->authorize('share', $collection);

        if (PublicShare::where('collection_id', $collection->id)->exists()) {
            return response()->json('', Response::HTTP_BAD_REQUEST);
        }

        $share = new PublicShare;
        $share->token = $request->token;
        $share->collection_id = $request->collection_id;
        $share->permission = 4;
        $share->created_by = Auth::user()->id;
        $share->is_active = $request->is_active;

        if ($request->filled('password')) {
            $share->password = Hash::make($request->password);
        }

        $share->save();

        return response()->json(['data' => $share], 201);
    }

    public function update(Request $request, int $id)
    {
        $validatedData = $this->validate($request, [
            'token' => 'string|required',
            'collection_id' => 'integer|required',
            'is_active' => 'boolean|required',
            'password' => 'nullable|string',
        ]);

        $share = PublicShare::find($id);
        if (!$share) {
            return response()->json('Share not found', 404);
        }

        if (isset($request->collection_id)) {
            $collection = Collection::find($request->collection_id);
            if (!$collection) {
                return response()->json('Collection not found', 404);
            }
        } else {
            $collection = Collection::find($share->collection_id);
        }

        $this->authorize('share', $collection);

        $updateData = [
            'token' => $validatedData['token'],
            'collection_id' => $validatedData['collection_id'],
            'is_active' => isset($request->is_active) ? boolval($request->is_active) : $share->is_active,
        ];

        // Handle password: hash if provided, clear if empty string
        if ($request->has('password')) {
            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            } else {
                $updateData['password'] = null;
            }
            // Invalidate any existing verified_token when password changes
            $updateData['verified_token'] = null;
        }

        $share->update($updateData);

        return response()->json(['data' => $share], 200);
    }

    public function destroy($id)
    {
        $share = PublicShare::find($id);

        if ($share) {
            $this->authorize('delete', $share);
            $share->delete();
            return response()->json('', 204);
        } else {
            return response()->json('Share not found.', 404);
        }
    }

    public function me()
    {
        $share = Auth::guard('share')->user();

        if ($share && $share->password_required) {
            return response()->json([
                'data' => [
                    'id' => $share->id,
                    'password_required' => true,
                ],
            ]);
        }

        return response()->json(['data' => $share]);
    }

    public function verify(Request $request)
    {
        $this->validate($request, [
            'token' => 'required|string',
            'password' => 'required|string',
        ]);

        $share = PublicShare::where('token', $request->token)
            ->where('is_active', true)
            ->first();

        if (!$share) {
            return response()->json('Share not found.', 404);
        }

        if (empty($share->password)) {
            return response()->json('This share does not require a password.', 400);
        }

        if (!Hash::check($request->password, $share->password)) {
            return response()->json('Invalid password.', 403);
        }

        // Generate a verified token and persist it
        $verifiedToken = Str::random(64);
        $share->verified_token = $verifiedToken;
        $share->save();

        return response()->json([
            'data' => [
                'verified_token' => $verifiedToken,
            ],
        ]);
    }
}
