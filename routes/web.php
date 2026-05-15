<?php

use App\Livewire\Home;
use App\Livewire\ContactMatrix;
use App\Livewire\AgentTaskCenter;
use App\Livewire\ChatCockpit;
use App\Livewire\SystemSettings;
use App\Livewire\NexusWeb;
use App\Livewire\NexusLive;
use App\Livewire\MemoryManager;
use App\Livewire\SystemMonitor;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/contacts', ContactMatrix::class)->name('contacts');
Route::get('/contacts/{id}', \App\Livewire\ContactProfile::class)->name('contacts.profile');
Route::get('/tasks', AgentTaskCenter::class)->name('tasks');
Route::get('/chat/{id}', ChatCockpit::class)->name('chat.cockpit');
Route::get('/nexus-web', NexusWeb::class)->name('nexus-web');
Route::get('/nexus-live', NexusLive::class)->name('nexus-live');
Route::get('/memory', MemoryManager::class)->name('memory');
Route::get('/monitor', SystemMonitor::class)->name('monitor');
// Legacy routes — kept as redirects for backward compatibility
Route::get('/gemini-manager', function () {
    return redirect()->route('settings');
})->name('gemini-manager');
Route::get('/gemini', function () {
    return redirect()->route('settings');
})->name('gemini');

Route::get('/settings', SystemSettings::class)->name('settings');
Route::get('/tools', App\Livewire\ToolsDashboard::class)->name('tools')->middleware(['web']);
Route::get('/aihub', App\Livewire\AiPlayground::class)->name('aihub')->middleware(['web']);

// Auth routes
Route::post('/logout', function () {
    auth()->logout();
    return redirect('/');
})->name('logout');
