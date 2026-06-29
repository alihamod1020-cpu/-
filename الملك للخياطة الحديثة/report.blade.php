@extends('layouts.app')

@section('content')
<div class="container mt-4 no-print">
    <div class="card p-3 mb-4">
        <h4 class="mb-3">تصفية التقارير (شهري / سنوي)</h4>
        <form method="GET" action="{{ route('reports.index') }}" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">الشهر</label>
                <select name="month" class="form-select">
                    <option value="">كل الأشهر</option>
                    @for ($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}" {{ request('month') == $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">السنة</label>
                <input type="number" name="year" class="form-control" value="{{ request('year', date('Y')) }}">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">عرض التقرير</button>
            </div>
        </form>
    </div>

    <!-- أزرار التحكم والتصدير -->
    <div class="d-flex gap-2 mb-3">
        <button onclick="window.print()" class="btn btn-success">🖨️ طباعة التقرير الفورية</button>
        <button onclick="exportToPDF()" class="btn btn-danger">📄 حفظ كـ PDF</button>
    </div>
</div>

<!-- منطقة التقرير القابلة للطباعة والحفظ -->
<div id="report-invoice" class="printable-area p-4 bg-white border">
    <div class="text-center mb-4">
        <h2>تقرير الأداء المالي والمبيعات</h2>
        <p>الفترة: {{ request('month', 'كل الأشهر') }} / {{ request('year', date('Y')) }}</p>
    </div>

    <table class="table table-bordered text-center">
        <thead class="table-light">
            <tr>
                <th>إجمالي المبيعات</th>
                <th>إجمالي المشتريات (الموردين)</th>
                <th>أجور ومسحوبات العمال</th>
                <th>صافي الأرباح المتوقعة</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-success">{{ number_format($totalSales, 2) }}</td>
                <td class="text-danger">{{ number_format($totalPurchases, 2) }}</td>
                <td class="text-warning">{{ number_format($totalWorkerWages, 2) }}</td>
                <td class="fw-bold">{{ number_format(($totalSales - $totalPurchases - $totalWorkerWages), 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>

<!-- تنسيقات CSS لضمان مظهر خفيف واحترافي عند الطباعة أو الحفظ -->
<style>
    @media print {
        body { background: none; color: #000; }
        .no-print { display: none !important; }
        .printable-area { border: none !important; padding: 0 !important; width: 100%; }
    }
</style>

<script>
    // دالة لتوليد وحفظ التقرير كـ PDF مبسط ونظيف
    function exportToPDF() {
        var element = document.getElementById('report-invoice');
        var opt = {
            margin:       0.5,
            filename:     'تقرير_المحل_' + new Date().toISOString().slice(0,10) + '.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
        };
        // تستدعي هذه الدالة مكتبة html2pdf الخفيفة لإنشاء الملف فورياً
        html2pdf().set(opt).from(element).save();
    }
</script>
@endsection