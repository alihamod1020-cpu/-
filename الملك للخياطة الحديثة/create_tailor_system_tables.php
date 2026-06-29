use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول المستخدمين مع تحديد الصلاحية (مدير أو موظف)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'employee'])->default('employee'); // تحديد الصلاحية
            $table->rememberToken();
            $table->timestamps();
        });

        // 2. جدول الموردين
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->decimal('balance', 10, 2)->default(0.00)->comment('الرصيد الحالي للمورد');
            $table->timestamps();
        });

        // 3. جدول الموظفين والعمال
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->enum('wage_type', ['daily', 'monthly', 'piece'])->comment('يومي، شهري، بالقطعة');
            $table->decimal('wage_amount', 10, 2)->comment('قيمة الأجر الثابت أو سعر القطعة');
            $table->timestamps();
        });

        // 4. جدول كشف حساب الموظفين (العمليات المالية والسلف)
        Schema::create('employee_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['credit', 'debit'])->comment('credit: مستحقات له، debit: سحب وسلف عليه');
            $table->decimal('amount', 10, 2);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_transactions');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('users');
    }
};