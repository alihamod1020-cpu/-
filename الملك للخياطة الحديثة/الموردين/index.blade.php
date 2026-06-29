@extends('layouts.app')

@section('content')
<div class="container mt-4 no-print">
    <div class="row g-4">
        <!-- 1. قسم إضافة مورد جديد -->
        <div class="col-md-4">
            <div class="card shadow-sm p-4 bg-white">
                <h5 class="text-primary mb-3 text-end">🏬 إضافة مورد أقمشة جديد</h5>
                <form action="{{ route('suppliers.store') }}" method="POST">
                    @csrf
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">اسم المورد / الشركة</label>
                        <input type="text" name="name" class="form-control text-end" placeholder="مثال: شركة الأقمشة المتميزة" required>
                    </div>
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">رقم الهاتف</label>
                        <input type="text" name="phone" class="form-control text-end" placeholder="07xxxxxxxx">
                    </div>
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">الرصيد الافتتاحي (إن وجد)</label>
                        <input type="number" step="0.01" name="balance" class="form-control text-center" value="0.00">
                        <small class="text-muted d-block mt-1 text-end">أدخل مبلغاً موجباً إذا كان يطلبك مالاً، أو سالباً إذا كنت تطلبه</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">💾 حفظ المورد سحابياً</button>
                </form>
            </div>
        </div>

        <!-- 2. قسم عرض الموردين وجرد المخزون -->
        <div class="col-md-8">
            <div class="card shadow-sm p-4 bg-white mb-4">
                <h4 class="text-secondary mb-4 text-end">🤝 حسابات الموردين الحالية</h4>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>اسم المورد</th>
                                <th>رقم الهاتف</th>
                                <th>الحساب المتبقي له</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($suppliers as $supplier)
                            <tr>
                                <td class="fw-bold">{{ $supplier->name }}</td>
                                concept<td>{{ $supplier->phone ?? '---' }}</td>
                                <td class="fw-bold {{ $supplier->balance > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($supplier->balance, 2) }}
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="paySupplier({{ $supplier->id }})">💸 تسديد مبلغ</button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. قسم جرد كميات الأقمشة المتبقية خفيف جداً -->
            <div class="card shadow-sm p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <button onclick="window.print()" class="btn btn-sm btn-success">🖨️ طباعة تقرير الجرد</button>
                    <h4 class="text-secondary m-0 text-end">📦 جرد كميات الأقمشة بالمحل</h4>
                </div>
                <div class="table-responsive" id="inventoryPrintArea">
                    <table class="table table-bordered text-center">
                        <thead class="table-light">
                            <tr>
                                <th>نوع القماش / الصنف</th>
                                <th>الكمية المتبقية الحالية</th>
                                <th>حالة المخزون</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inventoryItems as $item)
                            <tr>
                                <td class="fw-bold">{{ $item->name }}</td>
                                <td>{{ $item->stock_qty }} طاقة/متر</td>
                                <td>
                                    @if($item->stock_qty <= 2)
                                        <span class="badge bg-danger">🔴 شارف على النفاذ</span>
                                    @else
                                        <span class="badge bg-success">🟢 متوفر</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // دالة لتسجيل المبالغ المدفوعة للموردين سحابياً لتحديث الحساب فوراً
    function paySupplier(supplierId) {
        let amount = prompt("أدخل المبلغ المراد تسديده للمورد:");
        if (amount) {
            fetch(`/suppliers/${supplierId}/pay`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ amount: amount })
            }).then(res => {
                if(res.ok) alert("تم تحديث حساب المورد سحابياً وتقليص المديونية بنجاح!");
                location.reload();
            });
        }
    }
</script>
@endsection