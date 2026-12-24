@extends('layouts.app')

@section('title', 'إدارة المستخدمين')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">إدارة المستخدمين</h2>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4">
        <div class="input-group">
            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="ابحث عن اسم، هاتف..">
            <button class="btn btn-primary"><i class="bi bi-search"></i> بحث</button>
        </div>
    </form>

    <div class="table-responsive shadow-sm">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>الاسم</th>
                    <th>الهاتف</th>
                    <th>النوع</th>
                    <th>رصيد المحفظة</th> <th>الحالة</th>
                    <th class="text-center">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                    <td>{{ $user->mobile_number }}</td>
                    <td>{{ $user->user_type == 'tenant' ? 'مستأجر' : 'مالك' }}</td>
                    <td>
                        <span class="badge bg-info text-dark shadow-sm" style="font-size: 0.9rem;">
                            {{ number_format($user->wallet->balance ?? 0, 2) }} $
                        </span>
                    </td>
                    <td>
                        @if($user->is_approved)
                            <span class="badge bg-success">موافق عليه</span>
                        @else
                            <span class="badge bg-warning text-dark">قيد الموافقة</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!$user->is_approved)
                            <form method="POST" action="{{ route('admin.users.approve', $user) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> موافقة</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.reject', $user) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-danger"><i class="bi bi-x-circle"></i> رفض</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.users.delete', $user) }}" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف المستخدم؟')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i> حذف</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted p-4">لا توجد بيانات مطابقة للبحث.</td>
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
