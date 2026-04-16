<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\SMS\Librarian\LibrarianDashboardController; // or Teacher, Parent, etc.

// librabina 
// Route::group(['middleware' => 'librarian'], function () {
//     Route::get('/librarian/dashboard', [LibrarianDashboardController::class, 'index']);  
//     Route::get('librarian/account', [UserController::class, 'MyAccount']);
//     Route::post('librarian/account', [UserController::class, 'update']);
//     Route::get('librarian/profile/change_password', [UserController::class, 'change_password']);
//     Route::post('librarian/profile/change_password', [UserController::class, 'update_change_password']);
//     // library
//     Route::get('librarian/library/book/list', [LibraryController::class, 'bookListLibrarian']);
//     Route::get('librarian/library/book/add', [LibraryController::class, 'bookAddLibrarian']);
//     Route::post('librarian/library/book/add', [LibraryController::class, 'bookInsertLibrarian']);
//     Route::get('librarian/library/book/edit/{id}', [LibraryController::class, 'bookEditLibrarian']);
//     Route::post('librarian/library/book/edit/{id}', [LibraryController::class, 'bookUpdateLibrarian']);
//     Route::get('librarian/library/book/delete/{id}', [LibraryController::class, 'bookDeleteLibrarian']);

//     // Issues
//     Route::get('librarian/library/issue/list', [LibraryController::class, 'issueListLibrarian']);
//     Route::get('librarian/library/issue/add', [LibraryController::class, 'issueAddLibrarian']);
//     Route::post('librarian/library/issue/add', [LibraryController::class, 'issueInsertLibrarian']);
//     Route::get('librarian/library/issue/edit/{id}', [LibraryController::class, 'issueEditLibrarian']);
//     Route::get('librarian/library/issue/return/{id}', [LibraryController::class, 'returnFormLibrarian']);
//     Route::post('librarian/library/issue/return/{id}', [LibraryController::class, 'returnBookLibrarian']);
//     Route::get('librarian/library/issue/delete/{id}', [LibraryController::class, 'issueDeleteLibrarian']);
//     Route::post('librarian/library/issue/edit/{id}', [LibraryController::class, 'issueUpdateLibrarian']);   
//       // Fine
//     Route::get('librarian/library/fine/list', [LibraryController::class, 'fineListLibrarian']);
//     Route::get('librarian/library/fine/collect/{id}', [LibraryController::class, 'fineCollectLibrarian']);
//     Route::post('librarian/library/fine/collect/{id}', [LibraryController::class, 'fineCollectSubmitLibrarian']);
//     Route::post('librarian/library/fine/waive/{id}', [LibraryController::class, 'fineWaiveLibrarian']);   
//     Route::get('librarian/library/fine/report', [LibraryController::class, 'fineReportLibrarian']);   
//     Route::get('librarian/library/return_policy', [LibraryController::class, 'returnPolicyLibrarian']);

//     // Chat
//     Route::get('librarian/chat', [ChatController::class, 'chat']);
//     Route::post('librarian/chat/submit', [ChatController::class, 'submitChat']);
//     Route::post('librarian/chat/search_user', [ChatController::class, 'getChatSearchUser']);
//     Route::post('librarian/chat/get_messages', [ChatController::class, 'getChatMessages']);
//     Route::post('librarian/chat/search_all_users', [ChatController::class, 'searchAllUsers']);
// });