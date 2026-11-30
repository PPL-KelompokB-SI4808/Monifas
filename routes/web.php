<?php

use App\Http\Controllers\ProfileController;
use App\Models\User;
use App\Support\Rbac\RolePermissionMatrix;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('pages.home.index'))->name('home');

Route::middleware('auth')->get('/dashboard', function (Request $request): RedirectResponse {
    /** @var User $user */
    $user = $request->user();

    if (! $user->is_active) {
        abort(403, 'Akun Anda dinonaktifkan.');
    }

    return redirect()->route($user->defaultDashboardRoute());
})->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

foreach (glob(__DIR__.'/modules/*.php') as $moduleRoute) {
    require $moduleRoute;
}

Route::middleware('auth')->get('/dashboard/{module}/{submodule}', function (Request $request, string $module, string $submodule) {
    /** @var User $user */
    $user = $request->user();

    if (! $user->is_active) {
        abort(403, 'Akun Anda dinonaktifkan.');
    }

    $viewPath = "pages.dashboard.{$module}.{$submodule}.index";

    if (! view()->exists($viewPath)) {
        abort(404);
    }

    if (! RolePermissionMatrix::canAccessSubmodule($user, $module, $submodule)) {
        abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk halaman ini.');
    }

    return view($viewPath);
})->name('dashboard.submodule');

require __DIR__.'/auth.php';
