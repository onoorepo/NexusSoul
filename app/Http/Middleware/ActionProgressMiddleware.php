<?php

namespace App\Http\Middleware;

use App\Services\ActionProgressService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActionProgressMiddleware
{
    protected ActionProgressService $actionProgress;

    public function __construct(ActionProgressService $actionProgress)
    {
        $this->actionProgress = $actionProgress;
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->shouldTrack($request)) {
            return $next($request);
        }

        $actionId = $this->actionProgress->startAction(
            'navigation',
            $this->getRequestDescription($request),
            2.0
        );

        $response = $next($request);

        $this->actionProgress->completeAction($actionId);

        return $response;
    }

    protected function shouldTrack(Request $request): bool
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return false;
        }

        return !$request->is('livewire/*') && $request->method() === 'GET';
    }

    protected function getRequestDescription(Request $request): string
    {
        $name = $request->route()?->getName() ?? $request->path();
        return "Loading {$name}";
    }
}