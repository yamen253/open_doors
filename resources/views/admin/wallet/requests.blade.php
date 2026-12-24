@extends('layouts.app')

@section('title', 'طلبات شحن المحفظة')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4 text-dark"><i class="bi bi-wallet2 text-primary"></i> إدارة طلبات شحن المحفظة</h2>



    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle bg-white mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-4">المستخدم</th>
                            <th>رقم الهاتف</th>
                            <th>المبلغ المطلوب</th>
                            <th>تاريخ الطلب</th>
                            <th>الحالة</th>
                            <th class="text-center pe-4">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold">{{ $req->user->first_name }} {{ $req->user->last_name }}</span>
                            </td>
                            <td>{{ $req->user->mobile_number }}</td>
                            <td><strong class="text-primary">{{ number_format($req->amount, 2) }} $</strong></td>
                            <td>{{ $req->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @if($req->status == 'pending')
                                    <span class="badge bg-warning text-dark px-3"><i class="bi bi-hourglass-split"></i> بانتظار التأكيد</span>
                                @elseif($req->status == 'approved')
                                    <span class="badge bg-success px-3"><i class="bi bi-check-circle"></i> تم الشحن</span>
                                @else
                                    <span class="badge bg-danger px-3"><i class="bi bi-x-circle"></i> مرفوض</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                @if($req->status == 'pending')

                                    <form method="POST" action="{{ route('admin.wallet.approve', $req->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success px-3 shadow-sm" onclick="return confirm('هل تأكدت من استلام المبلغ وتريد شحن محفظة المستخدم؟')">
                                            <i class="bi bi-check-lg"></i> موافقة
                                        </button>
                                    </form>


                                    <form method="POST" action="{{ route('admin.wallet.reject', $req->id) }}" class="d-inline ms-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger px-3 shadow-sm" onclick="return confirm('هل أنت متأكد من رفض طلب الشحن؟')">
                                            <i class="bi bi-x-lg"></i> رفض
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small italic">تمت المعالجة</span>
                                @endif
                            </td>
                        </tr>
                        @empty<tr>
                            <td colspan="6" class="text-center text-muted p-5">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                لا توجد طلبات شحن حالياً.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $requests->links() }}
    </div>
</div>
@endsection
