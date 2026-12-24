<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use App\Models\User;
use App\Models\TenantProfile;
use App\Models\OwnerProfile;
use App\Models\Apartment;
use App\Models\Booking;
class ProfileController extends Controller
{


public function me()
{
    $user = auth()->user();

    if (!$user) {
        return response()->json(['message' => 'the user is not exites '], 404);
    }


    $relation = ($user->user_type === 'owner') ? 'ownerProfile' : 'tenantProfile';
    $user->load([$relation, 'wallet']);

    $profile = $user->$relation;


    if ($profile) {

        $profile->personal_photo = $profile->personal_photo ? asset($profile->personal_photo) : null;
        $profile->id_photo = $profile->id_photo ? asset($profile->id_photo) : null;
    }

    return response()->json([
        'status' => 'success',
        'data' => [
            'id'             => $user->id,
            'mobile_number'  => $user->mobile_number,
            'user_type'      => $user->user_type,
            'first_name'     => $user->first_name,
            'last_name'      => $user->last_name,
            'is_approved'    => (bool)$user->is_approved,
            'wallet_balance' => $user->wallet ? $user->wallet->balance : 0,
            'profile'        => $profile
        ]
    ], 200);
}



public function updateProfile(Request $request)
{
    $user = auth()->user();


    $request->validate([
        'first_name'     => 'sometimes|nullable|string|max:255',
        'last_name'      => 'sometimes|nullable|string|max:255',
        'date_of_birth'  => 'sometimes|nullable|date',
        'personal_photo' => 'sometimes|nullable|image|mimes:jpg,jpeg,png',
        'id_photo'       => 'sometimes|nullable|image|mimes:jpg,jpeg,png',
    ]);

    try {
        return \DB::transaction(function () use ($request, $user) {


            $model = ($user->user_type === 'owner') ? \App\Models\OwnerProfile::class : \App\Models\TenantProfile::class;
            $profile = $model::firstOrNew(['user_id' => $user->id]);


            if ($request->filled('first_name')) $user->first_name = $request->first_name;
            if ($request->filled('last_name')) $user->last_name = $request->last_name;
            if ($request->filled('date_of_birth')) $user->date_of_birth = $request->date_of_birth;


            $profile->first_name = $user->first_name;
            $profile->last_name = $user->last_name;
            $profile->date_of_birth = $user->date_of_birth;

            if ($request->hasFile('personal_photo')) {

                $this->deleteOldFile($profile->personal_photo);


                $path = $this->uploadFile($request->file('personal_photo'), 'profiles/personal');
                $profile->personal_photo = $path;
                $user->personal_photo_path = $path;
            }


            if ($request->hasFile('id_photo')) {
                $this->deleteOldFile($profile->id_photo);

                $path = $this->uploadFile($request->file('id_photo'), 'profiles/ids');
                $profile->id_photo = $path;
                $user->id_photo_path = $path;
            }


            $user->save();
            $profile->save();


            return response()->json([
                'status' => 'success',
                'message' => 'the profile is updated succesfully ',
                'data' => [
                    'user' => $user,
                    'profile' => [
                        'personal_photo_url' => $profile->personal_photo ? asset($profile->personal_photo) : null,
                        'id_photo_url' => $profile->id_photo ? asset($profile->id_photo) : null,
                    ]
                ]
            ], 200);
        });
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'you have an erore during update the profile ',
            'error' => $e->getMessage()
        ], 500);
    }
}


private function uploadFile($file, $folder)
{
    $fileName = time() . '_' . uniqid() . '.' . $file->extension();
    $file->move(public_path('uploads/' . $folder), $fileName);
    return 'uploads/' . $folder . '/' . $fileName;
}


private function deleteOldFile($path)
{
    if ($path && file_exists(public_path($path))) {
        @unlink(public_path($path));
    }
}




public function myActivities()
{
    $user = auth()->user();

    if ($user->user_type === 'owner') {

        $data = $user->apartments()->withCount('bookings')->get();
        $label = 'my_apartments';
    } else {

        $data = \App\Models\Booking::where('tenant_id', $user->id)
                ->with('apartment')
                ->latest()
                ->get();
        $label = 'my_bookings';
    }

    return response()->json([
        $label => $data
    ]);
}


}
