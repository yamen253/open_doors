@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">لوحة التحكم</h2>

    <div class="row g-4">
        <div class="col-md-3"> <div class="card shadow-sm border-0 h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-people-fill text-primary" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">إجمالي المستخدمين</h5>
                    <p class="display-6 text-primary">{{ $users_count }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">الموافق عليهم</h5>
                    <p class="display-6 text-success">{{ $approved_count }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-hourglass-split text-warning" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">حسابات قيد الموافقة</h5>
                    <p class="display-6 text-warning">{{ $pending_count }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100 text-center bg-light">
                <div class="card-body">
                    <i class="bi bi-wallet2 text-danger" style="font-size: 3rem;"></i>
                    <h5 class="mt-3 text-danger">طلبات شحن معلقة</h5>
                    <p class="display-6 text-danger">{{ $pending_topups }}</p>
                    <a href="{{ route('admin.wallet.requests') }}" class="btn btn-sm btn-outline-danger">عرض الطلبات</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
