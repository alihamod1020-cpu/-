@extends('layouts.app')

@section('content')
<div class="container mt-4 no-print">
    <div class="row g-4">
        <!-- قسم إضافة موظف جديد -->
        <div class="col-md-4">
            <div class="card shadow-sm p-4 bg-white">
                <h5 class="text-primary mb-3 text-end">👤 إضافة عامل / موظف جديد</h5>
                <form action="{{ route('employees.store') }}" method="POST">
                    @csrf
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">اسم الموظف</label>
                        <input type="text" name="name" class="form-control text-end" required>
                    </div>
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">رقم الهاتف</label>
                        <input type="text" name="phone" class="form-control text-end" placeholder="07xxxxxxxx">
                    </div>
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">نوع الأجر</label>
                        <select name="wage_type" class="form-select text-end" required>
                            <option value="monthly">💵 راتب شهري ثابت</option>
                            <option value="daily">🗓️ أجر يومي</option>
                            <option value="piece">🪡 بالقطعة (لكل ثوب منجز)</option>
                        </select>
                    </div>
                    <div class="mb-3 text-end">
                        <label class="form-label fw-bold">قيمة الأجر / الراتب</label>
                        <input type="number" step="0.01" name="wage_amount" class="form-control text-center" placeholder="0.00" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">💾 حفظ الموظف سحابياً</button>
                </form>
            </div>
        </div>

        <!-- قسم عرض العمال وكشوفات الحساب -->
        <div class="col-md-8">
            <div class="card shadow-sm p-4 bg-white">
                <h4 class="text-secondary mb-4 text-end">🪡 قائمة عمال وموظفي المعمل والمحل</h4>
                
                <div class="table-responsive">
                    <table class="table table-striped table-bordered text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>اسم العامل</th>
                                <th>نوع الأجر</th>
                                <th>قيمة الأجر</th>
                                <th>إجراءات الحساب</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $employee)
                            <tr>
                                <td class="fw-bold">{{ $employee->name }}</td>
                                <td>
                                    @if($employee->wage_type == 'monthly') راتب شهري
                                    @elseif($employee->wage_type == 'daily') أجر يومي
                                    @else بالقطعة
                                    @endif
                                </td>
                                <td>{{ number_format($employee->wage_amount, 2) }}</td>
                                <td>
                                    <button class="btn btn-sm btn-info text-white" onclick="viewStatement({{ $employee->id }}, '{{ $employee->name }}')">📊 كشف حساب</button>
                                    <button class="btn btn-sm btn-warning text-dark" onclick="addTransaction({{ $employee->id }})">💸 سلفة / مكافأة</button>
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

<!-- نافذة كشف الحساب التفاعلية القابلة للطباعة والتصدير لـ PDF -->
<div class="modal fade" id="statementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light d-flex justify-content-between no-print">
                <h5 class="modal-title">📊 كشف حساب العامل: <span id="modalEmployeeName" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="printArea">
                <div class="text-center mb-4 printable-header">
                    <h3>كشف حساب مالي تفصيلي للموظف</h3>
                    <h4 id="printEmployeeName" class="text-secondary mt-2"></h4>
                    <p class="text-muted">تاريخ الاستخراج: {{ date('Y-m-d') }}</p>
                </div>
                
                <table class="table table-bordered text-center">
                    <thead class="table-light">
                        <tr>
                            <th>التاريخ</th>
                            <th>البيان / الملاحظات</th>
                            <th>مستحقات له (+)</th>
                            <th>مسحوبات وسلف عليه (-)</th>
                        </tr>
                    </thead>
                    <tbody id="statementRows">
                        <!-- تُحقن البيانات هنا تلقائياً بواسطة AJAX -->
                    </tbody>
                </table>
            </div>
            <div class="modal-footer bg-light no-print">
                <button onclick="window.print()" class="btn btn-success">🖨️ طباعة فورية</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        body * { display: none; }
        #printArea, #printArea * { display: block !important; }
        #printArea { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
    }
</style>

<script>
    function viewStatement(employeeId, employeeName) {
        document.getElementById('modalEmployeeName').innerText = employeeName;
        document.getElementById('printEmployeeName').innerText = employeeName;
        
        // جلب كشف الحساب سحابياً عبر دالة AJAX خفيفة وسريعة
        fetch(`/employees/${employeeId}/statement`)
            .then(response => response.json())
            .then(data => {
                let rows = '';
                data.forEach(trans => {
                    rows += `
                        <tr>
                            <td>${trans.created_at.slice(0, 10)}</td>
                            <td class="text-end">${trans.notes || '---'}</td>
                            <td class="text-success">${trans.type === 'credit' ? trans.amount : '0.00'}</td>
                            <td class="text-danger">${trans.type === 'debit' ? trans.amount : '0.00'}</td>
                        </tr>
                    `;
                });
                document.getElementById('statementRows').innerHTML = rows;
                new bootstrap.Modal(document.getElementById('statementModal')).show();
            });
    }

    function addTransaction(employeeId) {
        let amount = prompt("أدخل قيمة المبلغ المالي:");
        if (amount) {
            let notes = prompt("أدخل البيان (مثال: سلفة من الراتب، أو مكافأة إضافية):");
            let type = confirm("اضغط (OK) إذا كان المبلغ سلفة/مسحوبات على العامل، أو اضغط (Cancel) إذا كان مستحقات مكافأة له:") ? 'debit' : 'credit';
            
            // إرسال العملية المالية مباشرة للحفظ سحابياً بأمان
            fetch(`/employees/${employeeId}/transaction`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ amount: amount, notes: notes, type: type })
            }).then(res => {
                if(res.ok) alert("تم تحديث كشف حساب العامل سحابياً بنجاح!");
                location.reload();
            });
        }
    }
</script>
@endsection