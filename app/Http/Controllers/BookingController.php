<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Apartment;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use Carbon\Carbon;
use App\Notifications\BookingNotification;
class BookingController extends Controller
{



    public function store(Request $request)
{


    $request->validate([
        'apartment_id'   => 'required|exists:apartments,id',
        'start_date'     => 'required|date|after:today',
        'end_date'       => 'required|date|after:start_date',
        'payment_method' => 'required|in:wallet,cash',
        'location_info'  => 'nullable|string',
    ]);

      $user = $request->user();

    if ($user->user_type !== 'tenant') {
        return response()->json([
            'status' => 'error',
            'message' => 'sorry , this action is availabe for tenant only'
        ], 403);
    }

    try {
        return DB::transaction(function () use ($request) {
            $user = $request->user();
            $apartment = Apartment::lockForUpdate()->findOrFail($request->apartment_id);

            $startDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);
            $conflictExists = Booking::where('apartment_id', $apartment->id)
                ->whereIn('status', ['confirmed', 'pending_owner_approval'])
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->where('start_date', '<', $endDate)
                          ->where('end_date', '>', $startDate);
                })
                ->exists();

            if ($conflictExists) {
                return response()->json(['status' => 'error', 'message' => 'the apartment is already have booking'], 409);
            }

            $nights = $startDate->diffInDays($endDate) ?: 1;
            $totalPrice = $nights * $apartment->price_per_night;

            if ($request->payment_method === 'wallet') {

                $wallet = $user->wallet()->lockForUpdate()->first();

                if (!$wallet || $wallet->balance < $totalPrice) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'your balance is not enough you have chrage ' . ($totalPrice - ($wallet->balance ?? 0)) . ' extra'
                    ], 400);
                }

                $balanceBefore = $wallet->balance;

                $wallet->decrement('balance', $totalPrice);

                \App\Models\Transaction::create([
                    'wallet_id'      => $wallet->id,
                    'amount'         => $totalPrice,
                    'type'           => 'withdraw',
                    'description'    => "booking apartment number({$apartment->id}) of {$nights} nighis",
                    'balance_before' => $balanceBefore,
                    'balance_after'  => $wallet->balance,
                ]);
            }


            $booking = $user->bookings()->create([
                'apartment_id'    => $apartment->id,
                'start_date'      => $startDate->format('Y-m-d'),
                'end_date'        => $endDate->format('Y-m-d'),
                'total_price'     => $totalPrice,
                'payment_method'  => $request->payment_method,
                'location_info'   => $request->location_info,
                'status'          => 'pending_owner_approval',
            ]);
            if ($apartment->owner) {
    $apartment->owner->notify(new \App\Notifications\BookingNotification([
        'booking_id' => $booking->id,
        'title'      => 'you have a new booking ',
        'message'    => "you have a new booking of your apartment in {$apartment->city} by the tenant:{$user->first_name}",
        'status'     => 'pending_owner_approval'
    ]));
}

            return response()->json([
                'message' => 'the booking is done , if you do not pay cash the money is deducted from your wallet',
                'data' => [
                    'booking_id'  => $booking->id,
                    'total_price' => $totalPrice,
                    'new_balance' => $request->payment_method === 'wallet' ? $user->wallet->balance : null
                ]
            ], 201);


        });

    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'the booking is fall ' . $e->getMessage()
        ], 500);
    }
}



/**
 * عرض سجل الحجوزات الخاص بمالك العقارات
 */
public function ownerBookingsHistory(Request $request)
{
    $user = $request->user();

    $bookings = Booking::whereHas('apartment', function ($query) use ($user) {
        $query->where('owner_id', $user->id);
    })
    ->with([
        'apartment:id,city,price_per_night,image',
        'tenant:id,first_name,last_name,mobile_number'
    ])
    ->orderByRaw("CASE
        WHEN status = 'pending_owner_approval' THEN 1
        WHEN status = 'modified_pending_owner' THEN 2
        ELSE 3
    END")
    ->latest()
    ->paginate(15);

    $bookings->getCollection()->transform(function ($booking) {

        if ($booking->apartment && $booking->apartment->image) {
            $booking->apartment->image = asset($booking->apartment->image);
        }

        $booking->status_label = $this->getStatusLabel($booking->status);
        $booking->payment_label = $booking->payment_method === 'wallet' ? 'pay by wallet' : 'pay cash';

        return $booking;
    });

    return response()->json($bookings);
}

private function getPaymentMethodLabel($method)
{
    return $method === 'wallet' ? 'pay by wallet' : 'pay cash';
}



/**
 * عرض سجل الحجوزات الخاص بالمستأجر
 */


public function history(Request $request)
{
    $user = $request->user();

    if ($user->user_type !== 'tenant') {
        return response()->json([
            'status' => 'error',
            'message' => 'soory , this action is availabe for tenant only'
        ], 403);
    }

    \App\Models\Booking::where('tenant_id', $user->id)
        ->where('status', 'confirmed')
        ->where('end_date', '<', now()->format('Y-m-d'))
        ->update(['status' => 'completed']);

    $bookings = $user->bookings()
        ->with(['apartment:id,city,price_per_night,image'])
        ->orderBy('created_at', 'desc')
        ->paginate(10);


    $bookings->getCollection()->transform(function ($booking) {

        if ($booking->apartment && $booking->apartment->image) {
            $booking->apartment->image = asset($booking->apartment->image);
        }

        return [
            'id'               => $booking->id,
            'apartment_id'     => $booking->apartment_id,
            'apartment_city'   => $booking->apartment->city,
            'apartment_image'  => $booking->apartment->image,
            'start_date'       => $booking->start_date->format('Y-m-d'),
            'end_date'         => $booking->end_date->format('Y-m-d'),
            'total_price'      => (float) $booking->total_price,
            'status'           => $booking->status,
            'status_label'     => $this->getStatusLabel($booking->status),
            'payment_method'   => $booking->payment_method,
            'payment_label'    => $booking->payment_method === 'wallet' ? 'the pay is done by wallet' : 'the pay is done by cash',
            'is_pending'       => in_array($booking->status, ['pending_owner_approval', 'modified_pending_owner']),
            'can_be_rated'     => $booking->status === 'completed',
        ];
    });

    return response()->json($bookings);
}

private function getStatusLabel($status)
{
    $labels = [
        'pending_owner_approval' => 'the booking is waiting owner approval ',
        'modified_pending_owner' => 'the modify booking is waiting owner approval',
        'confirmed'              => 'confirmed booking',
        'cancelled'              => 'cancelled booking',
        'completed'              => 'completed booking',
    ];

    return $labels[$status] ?? 'undefined';
}



public function cancel(Booking $booking)
{

    if ($booking->tenant_id !== auth()->id()) {
        return response()->json(['message' => 'you cannot cancel this booking'], 403);
    }


    $restrictedStatuses = ['cancelled', 'completed'];
    if (in_array($booking->status, $restrictedStatuses)) {
        return response()->json(['message' => 'you cannot cancel booking now'], 400);
    }

    try {
        return DB::transaction(function () use ($booking) {


            if ($booking->payment_method === 'wallet') {
                $user = auth()->user();
                $wallet = $user->wallet()->lockForUpdate()->first();

                if ($wallet) {
                    $balanceBefore = $wallet->balance;


                    $wallet->increment('balance', $booking->total_price);

                    \App\Models\Transaction::create([
                        'wallet_id'      => $wallet->id,
                        'amount'         => $booking->total_price,
                        'type'           => 'deposit',
                        'description'    => "refund money of booking number({$booking->id})",
                        'balance_before' => $balanceBefore,
                        'balance_after'  => $wallet->balance,
                    ]);
                }
            }


            $booking->update(['status' => 'cancelled']);


            if ($booking->apartment && $booking->apartment->owner) {

                $apartmentTitle = $booking->apartment->title ?? $booking->apartment->city;

                $booking->apartment->owner->notify(new \App\Notifications\BookingNotification([
                    'booking_id' => $booking->id,
                    'title'      => 'the booking is cancel succesfully',
                    'message'    => 'the tenant is cancel the booking of apartment ' . $apartmentTitle,
                    'status'     => 'cancelled'
                ]));
            }
            if ($booking->apartment->owner) {
    $booking->apartment->owner->notify(new \App\Notifications\BookingNotification([
        'booking_id' => $booking->id,
        'title'      => 'the booking is cancelled ',
        'message'    => "the tenant cancelled his booking of your apartment in " . $booking->apartment->city,
        'status'     => 'cancelled'
    ]));
}

            return response()->json([
                'message' => $booking->payment_method === 'wallet'
                             ? 'the booking is cancel succesfully , and your money return to your wallet'
                             : 'the booking is cancel succesfully'
            ]);


        });
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'you have an erore during cancel the booking ' . $e->getMessage()
        ], 500);
    }
}


public function ownerApprove(Booking $booking)
{

    if ($booking->apartment->owner_id !== auth()->id()) {
        return response()->json(['message' => 'unauthorize'], 403);
    }


    $validStatuses = ['pending_owner_approval', 'modified_pending_owner'];

    if (!in_array($booking->status, $validStatuses)) {
        return response()->json([
            'message' => 'this request is done , or not need approval',
            'current_status' => $booking->status
        ], 400);
    }

    try {
        return DB::transaction(function () use ($booking) {


            $conflict = Booking::where('apartment_id', $booking->apartment_id)
                ->where('id', '!=', $booking->id)
                ->where('status', 'confirmed')
                ->where(function ($query) use ($booking) {
                    $query->where('start_date', '<', $booking->end_date)
                          ->where('end_date', '>', $booking->start_date);
                })->exists();

            if ($conflict) {
                return response()->json(['message' => 'your new booking is conflict with another booking'], 409);
            }


            $isModification = ($booking->status === 'modified_pending_owner');

            $booking->update(['status' => 'confirmed']);


if ($booking->tenant) {
    $msgType = ($booking->status === 'modified_pending_owner') ? 'modify booking' : 'request booking';
    $booking->tenant->notify(new \App\Notifications\BookingNotification([
        'booking_id' => $booking->id,
        'title'      => 'your booking is confirmed ',
        'message'    => "congratulation the owner is approve of your {$msgType} of apartment in " . ($booking->apartment->city),
        'status'     => 'confirmed'
    ]));
}

            return response()->json([
                'message' => 'the approve is done succesfully',
                'status' => 'confirmed'
            ]);
        });
    } catch (\Exception $e) {
        return response()->json(['message' => 'you have an erore' . $e->getMessage()], 500);
    }
}

    /**
     *)تعديل حجز للمستأجر.
     * يتطلب موافقة المالك على التعديل أيضاً )
     */


public function modify(Request $request, Booking $booking)
{

    if ($booking->tenant_id !== auth()->id()) {
        return response()->json(['message' => 'unauthorize'], 403);
    }


    $request->validate([
        'start_date' => 'required|date|after:today',
        'end_date'   => 'required|date|after:start_date',
    ]);

    $startDate = \Carbon\Carbon::parse($request->start_date);
    $endDate   = \Carbon\Carbon::parse($request->end_date);

    try {
        return DB::transaction(function () use ($request, $booking, $startDate, $endDate) {


            $conflictExists = Booking::where('apartment_id', $booking->apartment_id)
                ->where('id', '!=', $booking->id)
                ->whereIn('status', ['confirmed', 'pending_owner_approval'])
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->where('start_date', '<', $endDate)
                          ->where('end_date', '>', $startDate);
                })
                ->exists();

            if ($conflictExists) {
                return response()->json(['message' => 'new dates are conflict with another booking'], 409);
            }


            $apartment = $booking->apartment;
            $nights = $startDate->diffInDays($endDate) ?: 1;
            $newTotalPrice = $nights * $apartment->price_per_night;


            if ($booking->payment_method === 'wallet') {
                $user = auth()->user();
                $wallet = $user->wallet()->lockForUpdate()->first();
                $priceDifference = $newTotalPrice - $booking->total_price;

                if ($priceDifference > 0) {

                    if ($wallet->balance < $priceDifference) {
                        return response()->json(['message' => 'your balance is not enough for this modify ' . $priceDifference], 400);
                    }
                    $wallet->decrement('balance', $priceDifference);
                    $type = 'withdrawal';
                    $desc = "deducted from your wallet for modify booking number({$booking->id})";
                } elseif ($priceDifference < 0) {

                    $wallet->increment('balance', abs($priceDifference));
                    $type = 'deposit';
                    $desc = "return the difference of price({$booking->id})";
                }


                if ($priceDifference != 0) {
                    \App\Models\Transaction::create([
                        'wallet_id'      => $wallet->id,
                        'amount'         => abs($priceDifference),
                        'type'           => $type,
                        'description'    => $desc,
                        'balance_before' => $priceDifference > 0 ? $wallet->balance + $priceDifference : $wallet->balance - abs($priceDifference),
                        'balance_after'  => $wallet->balance,
                    ]);
                }
            }

            $booking->update([
                'start_date'  => $startDate->format('Y-m-d'),
                'end_date'    => $endDate->format('Y-m-d'),
                'total_price' => $newTotalPrice,
                'status'      => 'modified_pending_owner',
            ]);


if ($booking->apartment->owner) {
    $booking->apartment->owner->notify(new \App\Notifications\BookingNotification([
        'booking_id' => $booking->id,
        'title'      => 'request for modify booking ',
        'message'    => "the tenant want modify the bookin of your apartment in :" . $booking->apartment->city,
        'status'     => 'modified_pending_owner'
    ]));
}

            return response()->json([
                'message' => 'the modify is done , wait owner approval',
                'new_price' => $newTotalPrice
            ]);
        });
    } catch (\Exception $e) {
        return response()->json(['message' => 'you have an erore ' . $e->getMessage()], 500);
    }
}

public function ownerReject(Request $request, Booking $booking)
{

    if ($booking->apartment->owner_id !== auth()->id()) {
        return response()->json(['message' => 'unauthorize'], 403);
    }

    $request->validate([
        'reason' => 'nullable|string|max:255'
    ]);

    if (in_array($booking->status, ['cancelled', 'completed'])) {
        return response()->json(['message' => 'this booking is cancelled already , or completed already'], 400);
    }

    try {
        return DB::transaction(function () use ($request, $booking) {


            if ($booking->payment_method === 'wallet') {
                $tenant = $booking->tenant;

                $wallet = $tenant->wallet()->lockForUpdate()->first();

                if ($wallet) {
                    $balanceBefore = $wallet->balance;

                    $wallet->increment('balance', $booking->total_price);

                    \App\Models\Transaction::create([
                        'wallet_id'      => $wallet->id,
                        'amount'         => $booking->total_price,
                        'type'           => 'deposit',
                        'description'    => "return the money because the owner is rejected the booking number ({$booking->id})",
                        'balance_before' => $balanceBefore,
                        'balance_after'  => $wallet->balance,
                    ]);
                }
            }

            $booking->update(['status' => 'cancelled']);


if ($booking->tenant) {
    $reasonText = $request->reason ? " |the reason is : " . $request->reason : "";
    $booking->tenant->notify(new \App\Notifications\BookingNotification([
        'booking_id' => $booking->id,
        'title'      => 'sorry , your request for booking is rejected ',
        'message'    => "the request of booking is rejected for apartment in {$booking->apartment->city}.{$reasonText}",
        'status'     => 'rejected'
    ]));
}

            return response()->json([
                'message' => $booking->payment_method === 'wallet'
                             ? 'the rejected is done succesfully , and the money return to wallet'
                             : 'the booking is rejected succesfully'
            ]);
        });
    } catch (\Exception $e) {
        return response()->json(['message' => 'you have an erore ' . $e->getMessage()], 500);
    }
}

}
