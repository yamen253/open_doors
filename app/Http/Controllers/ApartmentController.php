<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ApartmentController extends Controller
{

public function index(Request $request)
{
    $query = Apartment::with(['owner:id,first_name,last_name'])
        ->where('is_active', true)
        ->latest();

    if ($request->filled('province')) {
        $query->where('province', $request->province);
    }

    if ($request->filled('city')) {
        $query->where('city', $request->city);
    }

    if ($request->filled('max_price')) {
        $query->where('price_per_night', '<=', (int)$request->max_price);
    }

    if ($request->filled('rooms')) {
        $query->where('number_of_rooms', (int)$request->rooms);
    }

    if ($request->boolean('has_internet')) {
        $query->where(function($q) {
            $q->whereJsonContains('other_specifications', 'internet')
              ->orWhereJsonContains('other_specifications', 'wifi')
              ->orWhereJsonContains('other_specifications', 'إنترنت')
              ->orWhereJsonContains('other_specifications', 'انترنت');
        });
    }

    if ($request->boolean('is_furnished')) {
        $query->where(function($q) {
            $q->whereJsonContains('other_specifications', 'furnished')
              ->orWhereJsonContains('other_specifications', 'مفروشة')
              ->orWhereJsonContains('other_specifications', 'مفروش');
        });
    }

    if ($request->filled(['check_in', 'check_out'])) {
        $checkIn = $request->check_in;
        $checkOut = $request->check_out;

        $query->whereDoesntHave('bookings', function ($q) use ($checkIn, $checkOut) {
            $q->whereIn('status', ['confirmed', 'pending_owner_approval'])
              ->where(function ($subQuery) use ($checkIn, $checkOut) {
                  $subQuery->where('start_date', '<', $checkOut)
                           ->where('end_date', '>', $checkIn);
              });
        });
    }

    $apartments = $query->paginate(15);

    $apartments->getCollection()->transform(function ($apartment) {
        if ($apartment->image) {
            $apartment->image = asset($apartment->image);
        }
        return $apartment;
    });

    return response()->json($apartments);
}

public function show(Apartment $apartment)
{

    $apartment->load([
        'owner' => function($query) {
            $query->select('id', 'first_name', 'last_name', 'mobile_number');
        },
        'ratings.user' => function($query) {
            $query->select('id', 'first_name');
        }
    ]);

    if ($apartment->image) {
        $apartment->image = asset($apartment->image);
    }

    $apartment->setAttribute('average_rating', round($apartment->ratings()->avg('rating'), 1) ?: 0);
    $apartment->setAttribute('reviews_count', $apartment->ratings()->count());

    return response()->json([
        'status' => true,
        'data' => $apartment
    ], 200);
}


public function store(Request $request)
{
    $user = Auth::user();

    if ($user->user_type !== 'owner') {
        return response()->json(['message' => 'Unauthorized. Only owners can add apartments.'], 403);
    }

    $validatedData = $request->validate([
        'province' => 'required|string|max:255',
        'city' => 'required|string|max:255',
        'price_per_night' => 'required|integer|min:1',
        'description' => 'required|string',
        'number_of_rooms' => 'required|integer|min:1',
        'other_specifications' => 'nullable|array',
        'image' => 'nullable|image|mimes:jpeg,png,jpg,webp',
    ]);

    if ($request->hasFile('image')) {
        $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();
        $request->image->move(public_path('uploads/apartments'), $imageName);
        $validatedData['image'] = 'uploads/apartments/' . $imageName;
    }

    $apartment = Apartment::create(array_merge($validatedData, [
        'owner_id' => $user->id,
        'is_active' => true,
    ]));

    if ($apartment->image) {
        $apartment->image = asset($apartment->image);
    }

    return response()->json([
        'message' => 'Apartment created successfully',
        'data' => $apartment
    ], 201);
}


    /**
     * تعديل شقة موجودة (للمالك فقط).
     */
public function modify(Request $request, Apartment $apartment)
{
    if (auth()->id() !== (int)$apartment->owner_id) {
        return response()->json(['message' => 'Unauthorized action.'], 403);
    }

    $validatedData = $request->validate([
        'province' => 'sometimes|required|string|max:255',
        'city' => 'sometimes|required|string|max:255',
        'price_per_night' => 'sometimes|required|integer|min:1',
        'description' => 'sometimes|required|string',
        'number_of_rooms' => 'sometimes|required|integer|min:1',
        'other_specifications' => 'nullable|array',
        'image' => 'nullable|image|mimes:jpeg,png,jpg,webp',
    ]);

    if ($request->hasFile('image')) {

        if ($apartment->image && file_exists(public_path($apartment->image))) {
            @unlink(public_path($apartment->image));
        }

        $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();
        $request->image->move(public_path('uploads/apartments'), $imageName);
        $validatedData['image'] = 'uploads/apartments/' . $imageName;
    }

    $apartment->update($validatedData);

    if ($apartment->image) {
        $apartment->image = asset($apartment->image);
    }

    return response()->json([
        'message' => 'Apartment updated successfully',
        'data' => $apartment->fresh()
    ], 200);
}
    /**
     * حذف شقة (للمالك).
     **/
public function destroy(Apartment $apartment)
{
    $user = auth()->user();

    if ( $user->id !== $apartment->owner_id) {
        return response()->json(['message' => 'Unauthorized action.'], 403);
    }

    $hasActiveBookings = $apartment->bookings()
        ->whereIn('status', ['confirmed', 'pending_owner_approval'])
        ->exists();

    if ($hasActiveBookings) {
        return response()->json([
            'message' => 'Cannot delete apartment with active or pending bookings. Please cancel bookings first.'
        ], 422);
    }

    if ($apartment->image && file_exists(public_path($apartment->image))) {
        @unlink(public_path($apartment->image));
    }

    $apartment->delete();

    return response()->json(['message' => 'Apartment deleted successfully.'], 200);
}
}
