<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\SMS\Accountant\AccountantDashboardController; // or Teacher, Parent, etc.

// Accountant
Route::group(['middleware' => 'accountant'], function () {
 
    // ── Dashboard ──────────────────────────────────────────────────────────
    Route::get('accountant/dashboard', [AccountantDashboardController::class, 'index']);
 
//     // ── Fee List ───────────────────────────────────────────────────────────
//     Route::get('accountant/fee/list', [StudentFeeController::class, 'accountantList']);
 
//     // ── Student Ledger (all fees for one student) ──────────────────────────
//     // MISSING — linked from dashboard & list via act-ledger button
//     Route::get('accountant/fee/student/{student_id}', [StudentFeeController::class, 'studentLedger']);
 
//     // ── Collect Payment (unified single+bulk page) ─────────────────────────
//     // collect() redirects → bulk-collect with ?focus=id
//     Route::get('accountant/fee/collect/{id}',  [StudentFeeController::class, 'collectPayment']);
//     Route::post('accountant/fee/collect/{id}', [StudentFeeController::class, 'submitPayment']);
 
//     // ── Bulk Collect (unified collect page, also handles single via ?focus) ─
//     // MISSING — collect() and collectPayment() both redirect here
//     Route::get('accountant/fee/bulk-collect/{student_id}',  [StudentFeeController::class, 'bulkCollect']);
//     Route::post('accountant/fee/bulk-collect/{student_id}', [StudentFeeController::class, 'bulkCollectStore']);
 
//     // ── Receipt (shown after every payment — single or multiple fees) ──────
//     // NOTE: uses student_id NOT fee_id
//     Route::get('accountant/fee/receipt/{student_id}', [StudentFeeController::class, 'receipt']);
 
//     // ── Invoice (full printable invoice for a student) ─────────────────────
//     // MISSING — linked from receipt blade "Full Invoice" button
//     Route::get('accountant/fee/invoice/{student_id}', [StudentFeeController::class, 'invoice']);
 
//     // ── Payment Report ─────────────────────────────────────────────────────
//     Route::get('accountant/fee/payment_report', [StudentFeeController::class, 'paymentReport']);
//  Route::get('accountant/fee/report-invoice', [StudentFeeController::class, 'reportInvoice']);
//     // ── Account / Profile ──────────────────────────────────────────────────
//     Route::get('accountant/account',  [UserController::class, 'MyAccount']);
//     Route::post('accountant/account', [UserController::class, 'update']);
//     Route::get('accountant/profile/change_password',  [UserController::class, 'change_password']);
//     Route::post('accountant/profile/change_password', [UserController::class, 'update_change_password']);
 
//      // Chat
//     Route::get('accountant/chat', [ChatController::class, 'chat']);
//     Route::post('accountant/chat/submit', [ChatController::class, 'submitChat']);
//     Route::post('accountant/chat/search_user', [ChatController::class, 'getChatSearchUser']);
//     Route::post('accountant/chat/get_messages', [ChatController::class, 'getChatMessages']);
//     Route::post('accountant/chat/search_all_users', [ChatController::class, 'searchAllUsers']);
//     // library fine 
//     Route::get('accountant/library/fine/list', [LibraryController::class, 'fineListAccountant']);
//     Route::get('accountant/library/fine/collect/{id}', [LibraryController::class, 'fineCollectAccountant']);
//     Route::post('accountant/library/fine/collect/{id}', [LibraryController::class, 'fineCollectSubmitAccountant']);
//     Route::post('accountant/library/fine/waive/{id}', [LibraryController::class, 'fineWaiveAccountant']);   
//     Route::get('accountant/library/fine/report', [LibraryController::class, 'fineReportAccountant']);   
//     Route::get('accountant/library/return_policy', [LibraryController::class, 'returnPolicyAccountant']);

});
