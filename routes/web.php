<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserDataTableController;
use App\Http\Controllers\Admin\UserProfileController;
use App\Http\Controllers\Admin\DiplomeImportController;
use App\Http\Controllers\Admin\EtudiantImportController;
use App\Http\Controllers\DiplomeDataTableController;
use App\Http\Controllers\DiplomeWorkflowController;
use App\Http\Controllers\ExcelExportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function (Request $request) {
    return redirect()->route(match ($request->user()->role) {
        'etudiant' => 'role.etudiant',
        'agent_scolarite' => 'role.agent-scolarite',
        'doyen' => 'role.doyen',
        'agent_presidence' => 'role.agent-presidence',
        'president' => 'role.president',
        'supadmyn' => 'role.supadmyn',
        default => 'role.fallback',
    });
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->name('role.')->group(function () {
    Route::get('/espace-etudiant', [DiplomeWorkflowController::class, 'etudiant'])->middleware('role:etudiant')->name('etudiant');
    Route::get('/espace-agent-scolarite', [DiplomeWorkflowController::class, 'agentScolarite'])->middleware('role:agent_scolarite')->name('agent-scolarite');
    Route::get('/espace-agent-scolarite/gestion', [DiplomeWorkflowController::class, 'agentScolariteGestion'])->middleware('role:agent_scolarite')->name('agent-scolarite.gestion');
    Route::get('/espace-doyen', [DiplomeWorkflowController::class, 'doyen'])->middleware('role:doyen')->name('doyen');
    Route::get('/espace-doyen/gestion', [DiplomeWorkflowController::class, 'doyenGestion'])->middleware('role:doyen')->name('doyen.gestion');
    Route::get('/espace-agent-presidence', [DiplomeWorkflowController::class, 'agentPresidence'])->middleware('role:agent_presidence')->name('agent-presidence');
    Route::get('/espace-agent-presidence/gestion', [DiplomeWorkflowController::class, 'agentPresidenceGestion'])->middleware('role:agent_presidence')->name('agent-presidence.gestion');
    Route::get('/espace-agent-presidence/gestion/{etablissement}', [DiplomeWorkflowController::class, 'agentPresidenceGestionEtablissement'])->middleware('role:agent_presidence')->name('agent-presidence.gestion.etablissement');
    Route::get('/espace-president', [DiplomeWorkflowController::class, 'president'])->middleware('role:president')->name('president');
    Route::get('/espace-president/gestion', [DiplomeWorkflowController::class, 'presidentGestion'])->middleware('role:president')->name('president.gestion');
    Route::get('/espace-president/gestion/{etablissement}', [DiplomeWorkflowController::class, 'presidentGestionEtablissement'])->middleware('role:president')->name('president.gestion.etablissement');
    Route::get('/espace-supadmyn', [DiplomeWorkflowController::class, 'supadmyn'])->middleware('role:supadmyn')->name('supadmyn');
    Route::view('/espace-utilisateur', 'roles.fallback')->name('fallback');
});

Route::middleware('auth')->group(function () {
    Route::get('/exports/{resource}', ExcelExportController::class)->name('exports.excel');
    Route::get('/diplomes/datatable/{context}', DiplomeDataTableController::class)->name('diplomes.datatable');
    Route::get('/diplomes/{diplome}/etudiant', [DiplomeWorkflowController::class, 'showEtudiant'])->name('diplomes.etudiant.show');
    Route::get('/diplomes/{diplome}', [DiplomeWorkflowController::class, 'show'])->name('diplomes.show');
    Route::post('/diplomes/{diplome}/transition', [DiplomeWorkflowController::class, 'transition'])->name('diplomes.transition');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'supadmyn'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/diplomes', 'admin.diplomes.index')->name('diplomes.index');
    Route::prefix('diplomes/import')->name('diplome-import.')->controller(DiplomeImportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/preview', 'preview')->name('preview');
        Route::post('/confirm', 'confirm')->name('confirm');
        Route::get('/template', 'template')->name('template');
        Route::get('/report/{importId}', 'report')->name('report');
    });
    Route::prefix('etudiants/import')->name('etudiant-import.')->controller(EtudiantImportController::class)->group(function () {
        Route::post('/preview', 'preview')->name('preview');
        Route::post('/confirm', 'confirm')->name('confirm');
        Route::get('/template', 'template')->name('template');
        Route::get('/report/{importId}', 'report')->name('report');
    });
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/datatable', UserDataTableController::class)->name('users.datatable');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password.update');
    Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/users/{user}/profile', [UserProfileController::class, 'edit'])->name('users.profile.edit');
    Route::put('/users/{user}/profile', [UserProfileController::class, 'update'])->name('users.profile.update');
});

require __DIR__.'/auth.php';
