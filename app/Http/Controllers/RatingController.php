<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RatingController extends Controller
{


public function store(Request $request, $apartmentId)
{
    $user = auth()->user();


    if ($user->user_type !== 'tenant') {
        return response()->json(['message' => 'the tenant only can rate apartments '], 403);
    }

    $request->validate([
        'rating' => 'required|integer|min:1|max:5',
        'comment' => 'nullable|string|max:1000',
    ]);


    $apartment = \App\Models\Apartment::find($apartmentId);
    if (!$apartment) {
        return response()->json(['message' => 'the apartment is not exites '], 404);
    }


    $booking = \App\Models\Booking::where('apartment_id', $apartmentId)
        ->where('tenant_id', $user->id)
        ->where(function($query) {
            $query->where('status', 'completed')
                  ->orWhere(function($q) {
                      $q->where('status', 'confirmed')
                        ->where('end_date', '<', now()->format('Y-m-d'));
                  });
        })
        ->first();

    if (!$booking) {
        return response()->json(['message' => 'sorry ,  you have complete the booking then you can rate'], 403);
    }


    if ($booking->status === 'confirmed') {
        $booking->update(['status' => 'completed']);
    }

    $rating = \App\Models\Rating::updateOrCreate(
        ['user_id' => $user->id, 'apartment_id' => $apartmentId],
        [
            'rating' => $request->rating,
            'comment' => $request->comment
        ]
    );


    $averageRating = \App\Models\Rating::where('apartment_id', $apartmentId)->avg('rating');
    $apartment->update([
        'average_rating' => round($averageRating, 1),
        'ratings_count' => \App\Models\Rating::where('apartment_id', $apartmentId)->count()
    ]);

    return response()->json([
        'status' => 'success',
        'message' => 'thank you for rating , your rating is added succesfully ',
        'data' => $rating
    ]);
}
}
