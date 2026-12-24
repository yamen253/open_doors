<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{


public function register(Request $request)
{

    $request->validate([
        'mobile_number'  => 'required|string|unique:users',
        'password'       => 'required|string|min:8|confirmed',
        'user_type'      => 'required|in:tenant,owner',
        'first_name'     => 'required|string|max:255',
        'last_name'      => 'required|string|max:255',
        'date_of_birth'  => 'required|date',
        'personal_photo' => 'required|image',
        'id_photo'       => 'required|image',
    ]);

    try {
        $user = DB::transaction(function () use ($request) {

if ($request->hasFile('personal_photo')) {
    $file = $request->file('personal_photo');
    $fileName = time() . '_' . uniqid() . '.' . $file->extension();
    $file->move(public_path('uploads/photos/personal'), $fileName);
    $personalPhotoPath = 'uploads/photos/personal/' . $fileName;
}

if ($request->hasFile('id_photo')) {
    $file = $request->file('id_photo');
    $fileName = time() . '_' . uniqid() . '.' . $file->extension();
    $file->move(public_path('uploads/photos/ids'), $fileName);
    $idPhotoPath = 'uploads/photos/ids/' . $fileName;
}

            $user = User::create([
                'mobile_number'       => $request->mobile_number,
                'password'            => Hash::make($request->password),
                'user_type'           => $request->user_type,
                'first_name'          => $request->first_name,
                'last_name'           => $request->last_name,
                'date_of_birth'       => $request->date_of_birth,
                'personal_photo_path' => $personalPhotoPath,
                'id_photo_path'       => $idPhotoPath,
                'is_approved'         => false,
            ]);

            $profileData = [
                'user_id'        => $user->id,
                'first_name'     => $request->first_name,
                'last_name'      => $request->last_name,
                'date_of_birth'  => $request->date_of_birth,
                'personal_photo' => $personalPhotoPath,
                'id_photo'       => $idPhotoPath,
            ];

            if ($user->user_type === 'owner') {
                \App\Models\OwnerProfile::create($profileData);
            } else {
                \App\Models\TenantProfile::create($profileData);
            }

            $user->wallet()->create(['balance' => 0]);

            return $user;
        });

        $relation = $user->user_type === 'owner' ? 'ownerProfile' : 'tenantProfile';

        return response()->json([
            'message' => 'the register is done , you have waiting the approve by admins',
            'user'    => $user->load(['wallet', $relation])
        ], 201);

    } catch (\Exception $e) {

        return response()->json([
            'message' => 'the register is fall , you have try register later',
            'error'   => $e->getMessage()
        ], 500);
    }
}


    /**
     * تسجيل الدخول وإرجاع الرصيد الحالي
     */
    public function login(Request $request)
    {
        $request->validate([
            'mobile_number' => 'required|string',
            'password'      => 'required|string',
        ]);

        $user = User::with('wallet')->where('mobile_number', $request->mobile_number)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'mobile_number' => ['Invalid credentials.'],
            ]);
        }

        if (!$user->is_approved) {
            return response()->json([
                'message' => 'Account pending admins approval.'
            ], 403);
        }

        $token = $user->createToken('authToken')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
            'balance' => $user->wallet ? $user->wallet->balance : 0
        ]);
    }

    /**
     * تسجيل الخروج
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Successfully logged out']);
    }
}
