<?php
namespace App\Http\Controllers;

use App\Models\WalletTopupRequest;
use Illuminate\Http\Request;

class WalletController extends Controller {

    public function requestTopup(Request $request) {

        $user = $request->user();

           if ($user->user_type !== 'tenant') {
           return response()->json([
            'status' => 'error',
            'message' => ' sorry , only tenant can send request for charge wallet'
        ], 403);
    }
        $request->validate(['amount' => 'required|numeric|min:1']);

        $topupRequest = WalletTopupRequest::create([
            'user_id' => auth()->id(),
            'amount' => $request->amount,
            'status' => 'pending'
        ]);

        return response()->json(['message' => 'your request sent to admin , please waiting for approve ', 'data' => $topupRequest]);
    }


    public function getMyWallet(Request $request) {

     $user = $request->user();

           if ($user->user_type !== 'tenant') {
           return response()->json([
            'status' => 'error',
            'message' => 'the wallet is not existes '
        ], 403);
    }

        $user = auth()->user()->load(['wallet', 'transactions' => function($q) {
            $q->latest()->take(10);
        }]);

        return response()->json($user);
    }
}
