<?php

namespace Tests\Feature\Ai;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\CopilotDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Schema-drift guard for the Copilot's data layer.
 *
 * Every query in CopilotDataService is wrapped in try/catch, so a renamed
 * table or column does NOT error — it silently turns into "no data" and the
 * AI stops knowing about that module. This suite seeds one real record into
 * every module and asserts the Copilot actually SEES it. If a migration
 * renames anything the Copilot reads, a test here goes red.
 */
class CopilotDataServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $student;
    private User $teacher;
    private int $classId;
    private int $sectionId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('aischool');
        tenancy()->initialize($this->tenant);

        $this->seedSchool();
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function svc(): CopilotDataService
    {
        return new CopilotDataService();
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  Seeding — one record per module, written with raw inserts so this
    //  test exercises the service's raw queries against the REAL schema.
    // ═══════════════════════════════════════════════════════════════════════

    private function seedSchool(): void
    {
        $tid   = $this->tenant->id;
        $today = now()->toDateString();
        $now   = now();

        // created_by columns are real FKs to users — make the admin first.
        $admin = $this->createTenantUser($this->tenant, ['name' => 'School Admin', 'user_type' => 1]);

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $tid, 'name' => '5', 'status' => 0, 'is_delete' => 0,
            'created_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->sectionId = DB::table('class_sections')->insertGetId([
            'tenant_id' => $tid, 'class_id' => $this->classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0, 'created_by' => $admin->id,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'name' => 'Aarav Sharma', 'user_type' => 3,
            'class_id' => $this->classId, 'section_id' => $this->sectionId,
            'roll_number' => '7', 'date_of_birth' => now()->subYears(11)->toDateString(),
        ]);
        $this->teacher = $this->createTenantUser($this->tenant, [
            'name' => 'Sunita Karki', 'user_type' => 2,
        ]);

        // Attendance: student absent today; teacher present today
        DB::table('student_attendances')->insert([
            'tenant_id' => $tid, 'student_id' => $this->student->id,
            'class_id' => $this->classId, 'attendance_date' => $today,
            'attendance_type' => 2, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('teacher_attendances')->insert([
            'tenant_id' => $tid, 'teacher_id' => $this->teacher->id,
            'attendance_date' => $today, 'attendance_type' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Fees: one overdue fee + one payment today
        $feeTypeId = DB::table('fee_types')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Monthly Tuition', 'amount' => 3000,
            'frequency' => 'monthly', 'status' => 1, 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $feeId = DB::table('student_fees')->insertGetId([
            'tenant_id' => $tid, 'student_id' => $this->student->id,
            'class_id' => $this->classId, 'fee_type_id' => $feeTypeId,
            'amount' => 3000, 'final_amount' => 3000,
            'paid_amount' => 500, 'status' => 'partial',
            'due_date' => now()->subDays(5)->toDateString(),
            'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('fee_payments')->insert([
            'tenant_id' => $tid, 'student_fee_id' => $feeId, 'amount' => 500,
            'payment_method' => 'cash', 'payment_date' => $today,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Library: one book, one issue
        $bookId = DB::table('books')->insertGetId([
            'tenant_id' => $tid, 'title' => 'Muna Madan', 'author' => 'Devkota',
            'quantity' => 4, 'available' => 3, 'status' => 1, 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('book_issues')->insert([
            'tenant_id' => $tid, 'book_id' => $bookId, 'member_id' => $this->student->id,
            'issue_date' => $today, 'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'issued', 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Hostel: hostel + room + active allotment
        $hostelId = DB::table('hostels')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Everest Boys Hostel',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $roomId = DB::table('hostel_rooms')->insertGetId([
            'tenant_id' => $tid, 'hostel_id' => $hostelId, 'room_no' => '101',
            'capacity' => 4, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('hostel_allotments')->insert([
            'tenant_id' => $tid, 'student_id' => $this->student->id,
            'hostel_id' => $hostelId, 'hostel_room_id' => $roomId,
            'allotted_at' => $now, 'status' => 'Active',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Transport: bus + route + active allotment
        $busId = DB::table('buses')->insertGetId([
            'tenant_id' => $tid, 'bus_number' => 'BA-1-KHA-1234', 'capacity' => 40,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $routeId = DB::table('bus_routes')->insertGetId([
            'tenant_id' => $tid, 'route_name' => 'Lakeside Route',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('bus_allotments')->insert([
            'tenant_id' => $tid, 'student_id' => $this->student->id,
            'bus_id' => $busId, 'bus_route_id' => $routeId, 'status' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Subject first (needed by exam schedule, homework, timetable)
        $subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Mathematics', 'status' => 0, 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Exams + schedule + marks
        $examId = DB::table('exams')->insertGetId([
            'tenant_id' => $tid, 'name' => 'First Terminal Exam',
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $scheduleId = DB::table('exam_schedules')->insertGetId([
            'tenant_id' => $tid, 'exam_id' => $examId, 'class_id' => $this->classId,
            'subject_id' => $subjectId, 'exam_date' => now()->addDays(10)->toDateString(),
            'full_mark' => 100, 'passing_mark' => 40,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('marks_registers')->insert([
            'tenant_id' => $tid, 'student_id' => $this->student->id,
            'class_id' => $this->classId, 'exam_id' => $examId,
            'exam_schedule_id' => $scheduleId,
            'theory_obtained' => 72, 'practical_obtained' => 18,
            'full_mark' => 100, 'passing_mark' => 40, 'is_absent' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Staff leave (pending)
        $leaveCategoryId = DB::table('staff_leave_categories')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Casual Leave', 'days' => 12,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('staff_leave_applications')->insert([
            'tenant_id' => $tid, 'employee_id' => $this->teacher->id,
            'staff_leave_category_id' => $leaveCategoryId,
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'days' => 2, 'reason' => 'Family event', 'status' => 'pending',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Notice
        DB::table('notice_boards')->insert([
            'tenant_id' => $tid, 'title' => 'Dashain Holiday Notice',
            'notice_date' => $today, 'message' => 'School closed for Dashain.',
            'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Admission enquiry (open)
        DB::table('reception_admission_enquiries')->insert([
            'tenant_id' => $tid, 'name' => 'Binod Thapa', 'mobile_no' => '9800000001',
            'enquiry_date' => $today, 'class_id' => $this->classId, 'status' => 'open',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Inventory: product at/below reorder level
        $invCatId = DB::table('inventory_categories')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Stationery', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('inventory_products')->insert([
            'tenant_id' => $tid, 'inventory_category_id' => $invCatId,
            'name' => 'Whiteboard Marker', 'code' => 'WM-001',
            'stock_qty' => 2, 'reorder_level' => 5,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Event
        DB::table('events')->insert([
            'tenant_id' => $tid, 'title' => 'Annual Sports Day', 'slug' => 'annual-sports-day',
            'start_date' => now()->addDays(5)->toDateString(), 'status' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Homework + timetable + class-teacher assignment
        DB::table('homeworks')->insert([
            'tenant_id' => $tid, 'class_id' => $this->classId, 'section_id' => $this->sectionId,
            'subject_id' => $subjectId, 'title' => 'Fractions worksheet',
            'homework_date' => $today, 'submission_date' => now()->addDay()->toDateString(),
            'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        // weeks is a globally-seeded lookup table — reuse the existing row
        $weekId = DB::table('weeks')->where('name', 'Sunday')->value('id')
            ?? DB::table('weeks')->insertGetId(['name' => 'Sunday', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('class_subject_timetables')->insert([
            'tenant_id' => $tid, 'class_id' => $this->classId, 'section_id' => $this->sectionId,
            'subject_id' => $subjectId, 'teacher_id' => $this->teacher->id, 'week_id' => $weekId,
            'start_time' => '10:00:00', 'end_time' => '10:45:00',
            'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('assign_class_teachers')->insert([
            'tenant_id' => $tid, 'class_id' => $this->classId, 'section_id' => $this->sectionId,
            'teacher_id' => $this->teacher->id, 'status' => 0, 'is_delete' => 0,
            'created_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Payroll: paid payslip this month
        DB::table('staff_payslips')->insert([
            'tenant_id' => $tid, 'employee_id' => $this->teacher->id,
            'payslip_no' => 'PS-001', 'salary_year' => now()->year, 'salary_month' => now()->month,
            'basic_salary' => 30000, 'total_earnings' => 32000, 'total_deductions' => 2000,
            'net_salary' => 30000, 'status' => 'paid',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Office finance: one deposit (income), one expense
        $accountId = DB::table('office_accounts')->insertGetId([
            'tenant_id' => $tid, 'account_name' => 'Main Cash', 'opening_balance' => 0,
            'current_balance' => 4200, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $depositHeadId = DB::table('office_voucher_heads')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Rent Income', 'type' => 'income',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $expenseHeadId = DB::table('office_voucher_heads')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Supplies', 'type' => 'expense',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('office_transactions')->insert([
            ['tenant_id' => $tid, 'office_account_id' => $accountId,
             'office_voucher_head_id' => $depositHeadId, 'type' => 'deposit',
             'description' => 'Canteen rent',
             'amount' => 5000, 'credit' => 5000, 'debit' => 0, 'balance_after' => 5000,
             'transaction_date' => $today, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tid, 'office_account_id' => $accountId,
             'office_voucher_head_id' => $expenseHeadId, 'type' => 'expense',
             'description' => 'Chalk purchase',
             'amount' => 800, 'credit' => 0, 'debit' => 800, 'balance_after' => 4200,
             'transaction_date' => $today, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Visitor today
        DB::table('reception_visitor_logs')->insert([
            'tenant_id' => $tid, 'name' => 'Ram Bahadur', 'visit_date' => $today,
            'entry_time' => '10:15:00', 'number_of_visitors' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  Snapshot — every module must SEE its seeded record
    // ═══════════════════════════════════════════════════════════════════════

    public function test_snapshot_sees_every_module(): void
    {
        $ctx = $this->svc()->buildSnapshot();

        $this->assertSame(1, $ctx['total_students'], 'students');
        $this->assertSame(1, $ctx['total_staff'], 'staff');
        $this->assertSame(1, $ctx['total_classes'], 'classes');
        $this->assertStringContainsString('1 student', $ctx['class_list'][0] ?? '', 'per-class student count');

        $this->assertSame(1, $ctx['att_absent'], 'student attendance today');
        $this->assertSame(1, $ctx['teacher_att_present'], 'teacher attendance today');

        $this->assertEqualsWithDelta(2500.0, $ctx['outstanding_fees'], 0.01, 'outstanding fees');
        $this->assertSame(1, $ctx['overdue_count'], 'overdue fees');
        $this->assertEqualsWithDelta(500.0, $ctx['fees_collected_today'], 0.01, 'fees collected today');

        $this->assertSame(1, $ctx['library_total_books'], 'library books');
        $this->assertSame(1, $ctx['library_issued'], 'library issued');

        $this->assertSame(1, $ctx['hostel_total_rooms'], 'hostel rooms');
        $this->assertSame(1, $ctx['hostel_students'], 'hostel residents');

        $this->assertSame(1, $ctx['transport_buses'], 'buses');
        $this->assertSame(1, $ctx['transport_students'], 'transport students');

        $this->assertSame(1, $ctx['upcoming_exams'], 'upcoming exams');
        $this->assertSame('First Terminal Exam', $ctx['next_exam_name'], 'next exam');

        $this->assertSame(1, $ctx['leaves_pending'], 'pending leaves');
        $this->assertSame(1, $ctx['active_notices'], 'notices');
        $this->assertSame('Dashain Holiday Notice', $ctx['latest_notice'], 'latest notice');
        $this->assertSame(1, $ctx['enquiries_pending'], 'open enquiries');
        $this->assertSame(1, $ctx['inventory_low_stock'], 'inventory low stock');
        $this->assertSame(1, $ctx['events_upcoming'], 'events');
        $this->assertSame(1, $ctx['homework_pending_submissions'], 'homework');

        $this->assertEqualsWithDelta(30000.0, $ctx['payroll_paid_month'], 0.01, 'payroll paid');
        $this->assertEqualsWithDelta(5000.0, $ctx['finance_income_month'], 0.01, 'finance income');
        $this->assertEqualsWithDelta(800.0, $ctx['finance_expense_month'], 0.01, 'finance expense');
        $this->assertSame(1, $ctx['visitors_today'], 'visitors');
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  Detail fetchers — record-level lookups return real names
    // ═══════════════════════════════════════════════════════════════════════

    public function test_absent_students_today(): void
    {
        $out = $this->svc()->detailContext('Which students are absent today?');
        $this->assertStringContainsString('Aarav Sharma', $out);
    }

    public function test_overdue_fee_students(): void
    {
        $out = $this->svc()->detailContext('Which students have overdue fees? Give me the list.');
        $this->assertStringContainsString('Aarav Sharma', $out);
        $this->assertStringContainsString('2,500', $out);
    }

    public function test_fee_payments_today(): void
    {
        $out = $this->svc()->detailContext('How much was paid today? Show payments.');
        $this->assertStringContainsString('FEE PAYMENTS TODAY', $out);
        $this->assertStringContainsString('Aarav Sharma', $out);
    }

    public function test_exam_results_topper(): void
    {
        $out = $this->svc()->detailContext('Who is the topper? Show exam results.');
        $this->assertStringContainsString('Aarav Sharma', $out);
        $this->assertStringContainsString('90/100', $out); // 72 theory + 18 practical
    }

    public function test_student_profile_by_name(): void
    {
        $out = $this->svc()->detailContext('Tell me about Aarav Sharma');
        $this->assertStringContainsString('STUDENT PROFILE — Aarav Sharma', $out);
        $this->assertStringContainsString('Roll: 7', $out);
        $this->assertStringContainsString('2,500.00 pending', $out);
        $this->assertStringContainsString('Room 101', $out);
        $this->assertStringContainsString('Lakeside Route', $out);
        $this->assertStringContainsString('First Terminal Exam', $out);
    }

    public function test_staff_profile_by_name(): void
    {
        $out = $this->svc()->detailContext('Tell me about Sunita Karki');
        $this->assertStringContainsString('STAFF PROFILE — Sunita Karki', $out);
        $this->assertStringContainsString('Mathematics', $out);
        $this->assertStringContainsString('30,000.00 [paid]', $out);
    }

    public function test_pending_leaves(): void
    {
        $out = $this->svc()->detailContext('Who has pending leave applications?');
        $this->assertStringContainsString('Sunita Karki', $out);
    }

    public function test_payroll_detail(): void
    {
        $out = $this->svc()->detailContext('Show me this month payroll status');
        $this->assertStringContainsString('PAYROLL THIS MONTH', $out);
        $this->assertStringContainsString('Sunita Karki', $out);
    }

    public function test_office_finance_detail(): void
    {
        $out = $this->svc()->detailContext('What is our income and expense this month?');
        $this->assertStringContainsString('OFFICE FINANCE', $out);
        $this->assertStringContainsString('Canteen rent', $out);
    }

    public function test_visitors_today(): void
    {
        $out = $this->svc()->detailContext('Any visitors today?');
        $this->assertStringContainsString('Ram Bahadur', $out);
    }

    public function test_hostel_residents(): void
    {
        $out = $this->svc()->detailContext('Show me the hostel residents list');
        $this->assertStringContainsString('Aarav Sharma', $out);
        $this->assertStringContainsString('Room 101', $out);
    }

    public function test_transport_students(): void
    {
        $out = $this->svc()->detailContext('Which students use the bus? List them.');
        $this->assertStringContainsString('Lakeside Route', $out);
    }

    public function test_inventory_low_stock(): void
    {
        $out = $this->svc()->detailContext('Which items are low stock?');
        $this->assertStringContainsString('Whiteboard Marker', $out);
    }

    public function test_timetable_for_class(): void
    {
        $out = $this->svc()->detailContext('Show the timetable of class 5');
        $this->assertStringContainsString('Mathematics', $out);
        $this->assertStringContainsString('Sunita Karki', $out);
    }

    public function test_students_of_a_class_with_roll_numbers(): void
    {
        $out = $this->svc()->detailContext('Show me students in class 5');
        $this->assertStringContainsString('Aarav Sharma', $out);
        $this->assertStringContainsString('Roll: 7', $out);
    }

    public function test_birthdays(): void
    {
        DB::table('users')->where('id', $this->student->id)
            ->update(['date_of_birth' => now()->subYears(11)->toDateString()]);

        $out = $this->svc()->detailContext('Any birthdays coming up?');
        $this->assertStringContainsString('Aarav Sharma', $out);
    }

    public function test_open_enquiries(): void
    {
        $out = $this->svc()->detailContext('Show me the open admission enquiries list');
        $this->assertStringContainsString('Binod Thapa', $out);
    }

    public function test_book_catalog(): void
    {
        $out = $this->svc()->detailContext('What books are available in the library? List them.');
        $this->assertStringContainsString('Muna Madan', $out);
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  Isolation — the Copilot must never see another school's rows
    // ═══════════════════════════════════════════════════════════════════════

    public function test_copilot_data_is_tenant_isolated(): void
    {
        $other = $this->createTenant('otherschool');
        $this->createTenantUser($other, ['name' => 'Foreign Student', 'user_type' => 3]);

        // Tenant creation fires a provisioning listener that initializes and
        // then ENDS tenancy — restore our school's context before asserting.
        tenancy()->initialize($this->tenant);

        $ctx = $this->svc()->buildSnapshot();
        $this->assertSame(1, $ctx['total_students'], 'must not count the other school\'s student');

        $out = $this->svc()->detailContext('Show me all students list');
        $this->assertStringNotContainsString('Foreign Student', $out ?? '');
    }
}
