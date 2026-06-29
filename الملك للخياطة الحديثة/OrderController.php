namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    // شاشة عرض واجهة الفاتورة الجديدة
    public function create()
    {
        return view('orders.create');
    }

    // دالة استقبال وحفظ الفاتورة متعددة الأصناف سحابياً
    public function store(Request $request)
    {
        // التحقق من صحة المدخلات الأساسية
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'delivery_date' => 'required|date',
            'items' => 'required|array|min:1',
            'total_amount' => 'required|numeric',
            'paid_amount' => 'required|numeric',
            'remaining_amount' => 'required|numeric',
        ]);

        // استخدام نظام العمليات الآمنة (Database Transactions) لضمان عدم ضياع أي جزء من الفاتورة
        DB::transaction(function () use ($request) {
            
            // 1. فحص أو إنشاء العميل تلقائياً بحسب الاسم ورقم الهاتف
            $customer = Customer::firstOrCreate(
                ['name' => $request->customer_name],
                ['phone' => $request->customer_phone, 'length' => 0, 'shoulder' => 0, 'sleeve' => 0, 'neck' => 0] // مقاسات افتراضية يمكن تعديلها لاحقاً
            );

            // 2. إنشاء الفاتورة الأساسية
            $order = Order::create([
                'customer_id' => $customer->id,
                'total_amount' => $request->total_amount,
                'paid_amount' => $request->paid_amount,
                'remaining_amount' => $request->remaining_amount,
                'status' => 'pending', // حالة أولية: قيد الخياطة بالمعمل
                'delivery_date' => $request->delivery_date,
            ]);

            // 3. تكرار وحفظ الأصناف المتعددة التابعة لهذه الفاتورة
            foreach ($request->items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'item_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }
        });

        return redirect()->route('orders.create')->with('success', 'تم حفظ الفاتورة وتفاصيل تفصيل الأقمشة سحابياً بنجاح وبأمان!');
    }

    // دالة الحذف الآمنة (صلاحية المدير فقط)
    public function destroy($id)
    {
        if (Auth::user()->role !== 'admin') {
            return redirect()->back()->with('error', 'عذراً! لا تمتلك صلاحية المدير لحذف الفواتير أو تعديلها.');
        }

        $order = Order::findOrFail($id);
        $order->delete();

        return redirect()->back()->with('success', 'تم حذف الفاتورة وتطهير البيانات المالية المرتبطة بها بنجاح.');
    }
}