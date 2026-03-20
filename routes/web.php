<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use Illuminate\Support\Facades\Broadcast;


// ✅ Sirf yeh add karo — baaki sab same
Broadcast::routes(['middleware' => ['auth']]);

    Route::get('/', function () {
        return redirect()->route('login');
    });

    // Auth Routes (Login and Logout)
    Route::get('/login',[AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',[AuthController::class ,'login'])->name('login.post');
    Route::post('/logout',[AuthController::class,'logout'])->name('logout')->middleware('auth');
    Route::get('/registration',[AuthController::class,'showRegistration'])->name('registration');
    Route::post('/registration',[AuthController::class,'registration'])->name('registration.post');

    // Admin Routes (auth + admin middlwware) 
   Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

    Route::get('/', [AdminStudentController::class, 'index'])->name('dashboard');
    Route::get('/create', [AdminStudentController::class, 'create'])->name('create');
    Route::post('/', [AdminStudentController::class, 'store'])->name('store');
    Route::get('/{student}/edit', [AdminStudentController::class, 'edit'])->name('edit');
    Route::put('/{student}', [AdminStudentController::class, 'update'])->name('update');
    Route::delete('/{student}', [AdminStudentController::class, 'destroy'])->name('destroy');
    Route::post('/send-mail', [AdminStudentController::class, 'sendMail'])->name('sendMail');
    Route::post('/export-csv', [AdminStudentController::class, 'exportCsv'])->name('exportCsv');

    // ✅ Yeh add karo
    Route::get('/datatable-data', [AdminStudentController::class, 'datatableData'])->name('datatableData');

    Route::get('/files',                      [AdminStudentController::class, 'fileIndex'])->name('fileIndex');
    Route::post('/upload-file',               [AdminStudentController::class, 'uploadFile'])->name('uploadFile');
    Route::get('/files/{id}/fetch',           [AdminStudentController::class, 'fetchFile'])->name('fetchFile');
    Route::delete('/files/{id}/delete',       [AdminStudentController::class, 'deleteFile'])->name('deleteFile');
});
    // ── Regular user routes (only auth) ──────────────────────
    Route::middleware('auth')->group(function () {
        Route::resource('students', StudentController::class);
    });

    Route::middleware('auth')->group(function() {
        Route::get('/dashboard',[StudentController::class ,'dashboard'])->name('user.dashboard');
        
    });



    // Route::resource('students',StudentController::class); // we are writing this to avoid write this 
    // Route::get('/students', [StudentController::class, 'index']);
    // Route::get('/students/create', [StudentController::class, 'create']);
    // Route::post('/students', [StudentController::class, 'store']);
    // Route::get('/students/{student}', [StudentController::class, 'show']);
    // Route::get('/students/{student}/edit', [StudentController::class, 'edit']);
    // Route::put('/students/{student}', [StudentController::class, 'update']);
    // Route::delete('/students/{student}', [StudentController::class, 'destroy']); 
