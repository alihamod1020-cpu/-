@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="card shadow-sm p-4 bg-white">
        <h3 class="mb-4 text-primary border-bottom pb-2 text-end">🧾 إنشاء فاتورة جديدة (متعددة أو أحادية الأصناف)</h3>

        <form action="{{ route('orders.store') }}" method="POST">
            @csrf

            <!-- الجزء الأول: بيانات الزبون وتاريخ التسليم -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">اسم الزبون</label>
                    <input type="text" name="customer_name" class="form-control text-end" placeholder="أدخل اسم الزبون الكامل" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">رقم الهاتف</label>
                    <input type="text" name="customer_phone" class="form-control text-end" placeholder="07xxxxxxxx">
                </div>
                <div class="col-md-6 mt-3">
                    <label class="form-label fw-bold">تاريخ التسليم المتوقع</label>
                    <input type="date" name="delivery_date" class="form-control text-center" value="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <!-- الجزء الثاني: جدول الأصناف الديناميكي (أقمشة / خياطة) -->
            <h5 class="text-secondary mb-3 text-end">👗 تفاصيل التفصيل والأصناف</h5>
            <div class="table-responsive">
                <table class="table table-bordered text-center" id="itemsTable">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 45%;">نوع الصنف / القماش</th>
                            <th style="width: 15%;">الكمية</th>
                            <th style="width: 20%;">سعر الوحدة</th>
                            <th style="width: 20%;">الإجمالي</th>
                            <th style="width: 10%;">إجراء</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <!-- السطر الأول الافتراضي للفاتورة الأحادية -->
                        <tr class="item-row">
                            <td>
                                <input type="text" name="items[0][name]" class="form-control text-end" placeholder="مثال: ثوب سعودي - قماش ياباني" required>
                            </td>
                            <td>
                                <input type="number" name="items[0][quantity]" class="form-control text-center qty-input" value="1" min="1" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[0][price]" class="form-control text-center price-input" placeholder="0.00" required>
                            </td>
                            <td>
                                <input type="text" class="form-control text-center row-total" value="0.00" readonly>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" disabled>❌</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- زر إضافة صنف جديد للفواتير المتعددة الأصناف -->
            <div class="text-end mb-4">
                <button type="button" class="btn btn-sm btn-success" id="addRowBtn">➕ إضافة صنف آخر للفاتورة</button>
            </div>

            <!-- الجزء الثالث: الحسابات المالية الإجمالية -->
            <div class="row g-3 justify-content-end bg-light p-3 rounded border">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark">المبلغ الإجمالي كلي</label>
                    <input type="text" id="grandTotal" name="total_amount" class="form-control text-center fw-bold bg-white text-primary" value="0.00" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold text-success">المدفوع (العربون)</label>
                    <input type="number" step="0.01" id="paidAmount" name="paid_amount" class="form-control text-center fw-bold text-success" value="0.00" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold text-danger">المتبقي (الآجل)</label>
                    <input type="text" id="remainingAmount" name="remaining_amount" class="form-control text-center fw-bold bg-white text-danger" value="0.00" readonly>
                </div>
            </div>

            <div class="text-start mt-4">
                <button type="submit" class="btn btn-primary btn-lg px-5">💾 حفظ الفاتورة سحابياً</button>
            </div>
        </form>
    </div>
</div>

<!-- محرك جافا سكريبت الذكي لحساب الفاتورة تلقائياً وديناميكياً بدون تحميل الصفحة -->
<script>
    let rowIndex = 1;

    // إضافة سطر صنف جديد عند الضغط على زر (+)
    document.getElementById('addRowBtn').addEventListener('click', function() {
        const tbody = document.getElementById('itemsBody');
        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td><input type="text" name="items[${rowIndex}][name]" class="form-control text-end" placeholder="اسم صنف آخر" required></td>
            <td><input type="number" name="items[${rowIndex}][quantity]" class="form-control text-center qty-input" value="1" min="1" required></td>
            <td><input type="number" step="0.01" name="items[${rowIndex}][price]" class="form-control text-center price-input" placeholder="0.00" required></td>
            <td><input type="text" class="form-control text-center row-total" value="0.00" readonly></td>
            <td><button type="button" class="btn btn-sm btn-danger remove-row-btn">❌</button></td>
        `;
        tbody.appendChild(newRow);
        rowIndex++;
        
        // تفعيل زر الحذف للسطر الأول إذا كانت الفاتورة تحتوي على أكثر من صنف
        document.querySelector('.remove-row-btn').disabled = false;
        attachCalculations();
    });

    // حذف صنف وإعادة الحساب
    document.getElementById('itemsBody').addEventListener('click', function(e) {
        if(e.target.classList.contains('remove-row-btn')) {
            e.target.closest('tr').remove();
            calculateInvoice();
            
            // قفل زر الحذف لو بقي سطر واحد فقط
            const rows = document.querySelectorAll('.item-row');
            if(rows.length === 1) {
                document.querySelector('.remove-row-btn').disabled = true;
            }
        }
    });

    // دالة لحساب أسطر الفاتورة والإجماليات
    function calculateInvoice() {
        let grandTotal = 0;
        const rows = document.querySelectorAll('.item-row');
        
        rows.forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const total = qty * price;
            
            row.querySelector('.row-total').value = total.toFixed(2);
            grandTotal += total;
        });
        
        document.getElementById('grandTotal').value = grandTotal.toFixed(2);
        
        // حساب المتبقي تلقائياً
        const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
        const remaining = grandTotal - paid;
        document.getElementById('remainingAmount').value = remaining.toFixed(2);
    }

    // ربط المدخلات بالعملية الحسابية بلحظتها فور الكتابة
    function attachCalculations() {
        document.querySelectorAll('.qty-input, .price-input').forEach(input => {
            input.removeEventListener('input', calculateInvoice);
            input.addEventListener('input', calculateInvoice);
        });
    }

    document.getElementById('paidAmount').addEventListener('input', calculateInvoice);
    attachCalculations();
</script>
@endsection