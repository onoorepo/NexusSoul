<?php

namespace App\Providers;

use App\Models\Message;
use App\Observers\MessageObserver;
use App\Services\ActionProgressService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ActionProgressService::class, function () {
            return new ActionProgressService();
        });
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\URL::forceScheme('https');
        
        \Livewire\Livewire::setUpdateRoute(function ($handle) {
            return \Illuminate\Support\Facades\Route::post('/livewire/update', $handle);
        });
        
        \Livewire\Livewire::setScriptRoute(function ($handle) {
            return \Illuminate\Support\Facades\Route::get('/livewire/livewire.js', $handle);
        });

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ContactProfileUpdated::class,
            \App\Listeners\ClearContactCache::class
        );
        
\Illuminate\Support\Facades\Event::listen(
             \App\Events\GeminiKeyRotated::class,
             \App\Listeners\UpdateTaskOnKeyRotation::class
         );

         // Register Message observer for automatic last_message_at updates
         Message::observe(MessageObserver::class);
    }
}
