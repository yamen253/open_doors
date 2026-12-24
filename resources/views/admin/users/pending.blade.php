@extends('layouts.app')

@section('title', 'المستخدمون قيد الموافقة')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">المستخدمون قيد الموافقة</h2>

    <div class="table-responsive shadow-sm">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>الاسم</th>
                    <th>الهاتف</th>
                    <th>النوع</th>
                    <th>الصورة الشخصية</th>
                    <th>صورة الهوية</th>
                    <th class="text-center">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                    <td>{{ $user->mobile_number }}</td>
                    <td>{{ $user->user_type }}</td>
                    <td>
                        @if($user->personal_photo_path)
                            <img src="{{ asset($user->personal_photo_path) }}" alt="الصورة الشخصية" width="50" class="rounded">
                        @else
                            <span class="text-muted">لا يوجد</span>
                        @endif
                    </td>
                    <td>
                        @if($user->id_photo_path)
                            <img src="{{ asset($user->id_photo_path) }}" alt="صورة الهوية" width="50" class="rounded">
                        @else
                            <span class="text-muted">لا يوجد</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.users.approve', $user) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> موافقة</button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.reject', $user) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-danger"><i class="bi bi-x-circle"></i> رفض</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted">لا توجد طلبات معلّقة حاليًا.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $users->links() }}
    </div>
</div>
@endsection
