<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalletTopupRequest;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPanelController extends Controller
{
    // لوحة التحكم الرئيسية
    public function dashboard()
    {
        return view('admin.dashboard', [
            'users_count'    => User::count(),
            'pending_count'  => User::where('is_approved', false)->count(),
            'approved_count' => User::where('is_approved', true)->count(),
            'pending_topups' => WalletTopupRequest::where('status', 'pending')->count(),
            'pending_topups_count' => WalletTopupRequest::where('status', 'pending')->count(),
        ]);
    }



    public function usersIndex(Request $request)
{
    $q = $request->string('q')->toString();

    $users = User::query()
        ->with('wallet')
        ->when($q, function ($query) use ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('mobile_number', 'like', "%{$q}%");
            });
        })
        ->latest()
        ->paginate(12);

    return view('admin.users.index', compact('users', 'q'));
}

    // عرض المستخدمين قيد الموافقة فقط
    public function pendingUsers()
    {
        $users = User::where('is_approved', false)->latest()->paginate(12);
        return view('admin.users.pending', compact('users'));
    }

    // الموافقة على مستخدم جديد
    public function approveUser(User $user)
    {
        if ($user->is_approved) {
            return back()->with('error', 'the user is exits already');
        }

        $user->update(['is_approved' => true]);

        if (!$user->wallet) {
            $user->wallet()->create(['balance' => 0]);
        }

        return back()->with('success', 'the user is approved and the wallet is active');
    }

    // رفض وحذف مستخدم (قبل الموافقة)
    public function rejectUser(User $user)
    {
        if ($user->is_approved) {
            return back()->with('error', 'you cannot reject this user,you have delete this user');
        }
        $user->delete();
        return back()->with('success', 'the user is rejected succesfully');
    }

    // حذف مستخدم نهائياً
    public function deleteUser(User $user)
    {
        $user->delete();
        return back()->with('success', 'the user is deleted succesfully');
    }

    // عرض طلبات شحن المحفظة
    public function walletRequests()
    {
        $requests = WalletTopupRequest::with('user')->latest()->paginate(15);
        return view('admin.wallet.requests', compact('requests'));
    }

    // الموافقة على الشحن وتحديث الرصيد
    public function approveTopup($id)
    {
        $topupRequest = WalletTopupRequest::findOrFail($id);

        if ($topupRequest->status !== 'pending') {
            return back()->with('error', 'this request is done already');
        }

        try {
            DB::transaction(function () use ($topupRequest) {
                $user = $topupRequest->user;
                $wallet = $user->wallet()->lockForUpdate()->first();

                $balanceBefore = $wallet->balance;
                $wallet->increment('balance', $topupRequest->amount);

                Transaction::create([
                    'wallet_id'      => $wallet->id,
                    'amount'         => $topupRequest->amount,
                    'type'           => 'deposit',
                    'description'    => 'charge the wallet by admins',
                    'balance_before' => $balanceBefore,
                    'balance_after'  => $wallet->balance,
                ]);

                $topupRequest->update(['status' => 'approved']);
            });return back()->with('success', 'the wallet is charged succesfuuly');
        } catch (\Exception $e) {
            return back()->with('error', 'you have an errore ' . $e->getMessage());
        }
    }

    // رفض طلب شحن المحفظة
    public function rejectTopup($id)
    {
        $topupRequest = WalletTopupRequest::findOrFail($id);

        if ($topupRequest->status !== 'pending') {
            return back()->with('error', 'this request is done already');
        }

        $topupRequest->update(['status' => 'rejected']);
        return back()->with('success', 'the request of charged wallet is rejected succesfuly');
    }
}
