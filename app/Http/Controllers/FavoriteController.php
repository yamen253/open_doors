<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{

    public function store(Apartment $apartment)
    {
        $user = Auth::user();
if ($user->user_type !== 'tenant') {
        return response()->json(['message' => 'Unauthorized. Only tenant can add apartments to favorite.'], 403);
    }
        $favorite = Favorite::firstOrCreate([
            'user_id' => $user->id,
            'apartment_id' => $apartment->id,
        ]);

        return response()->json(['message' => 'Apartment added to favorites.', 'favorite' => $favorite], 201);
    }



public function index()
{

    $favorites = auth()->user()->favorites()
        ->with(['apartment.owner'])
        ->paginate(10);

    return response()->json($favorites);
}

    public function destroy(Apartment $apartment)
    {
        Auth::user()->favorites()
             ->where('apartment_id', $apartment->id)
             ->delete();

        return response()->json(['message' => 'Apartment removed from favorites.'], 200);
    }
}
