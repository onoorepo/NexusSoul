<?php

namespace App\Livewire\Traits;

use Livewire\Component;

trait HasSearch
{
    public bool $searchOpen = false;
    public string $searchQuery = '';
    public array $searchResults = [];
    public int $selectedResultIndex = 0;

    public bool $isCompact = false;
    public bool $isBlurred = false;
    public string $theme = 'cyberpunk';

    public function mountSearchState(): void
    {
        $this->isCompact = session()->get('header-is-compact', false);
        $this->isBlurred = session()->get('header-is-blurred', false);
        $this->theme = session()->get('header-theme', 'cyberpunk');
        $this->searchOpen = false;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
    }

    public function openSearch(): void
    {
        $this->searchOpen = true;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
    }

    public function closeSearch(): void
    {
        $this->searchOpen = false;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
    }

    public function updatedSearchQuery(string $value): void
    {
        $this->searchQuery = $value;
        $this->selectedResultIndex = 0;

        if (empty($value)) {
            $this->searchResults = [];
            return;
        }

        $this->searchResults = $this->parseSearchQuery($value);
    }

    protected function parseSearchQuery(string $query): array
    {
        $query = trim($query);

        if (preg_match('/^@(.+)$/i', $query, $matches)) {
            return $this->searchContactsForChat($matches[1]);
        }

        if (preg_match('/^(?:#|task:)(.+)$/i', $query, $matches)) {
            return $this->searchTaskById($matches[1]);
        }

        if (preg_match('/^\/(\w+)/', $query, $matches)) {
            return $this->searchCommands($matches[1]);
        }

        if (preg_match('/^(?:mem:|memory:)\s*(.+)$/i', $query, $matches)) {
            return $this->searchMemoryVectors($matches[1]);
        }

        return $this->handleSearch($query);
    }

    public function handleSearch(string $query): array
    {
        $results = [];

        $contactModel = app(\App\Models\Contact::class);
        $contacts = $contactModel
            ->where('name', 'like', "%{$query}%")
            ->orWhere('phone_number', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->take(5)
            ->get();

        foreach ($contacts as $contact) {
            $results[] = [
                'type' => 'contact',
                'label' => $contact->display_name,
                'route' => route('contacts.profile', $contact->id),
                'description' => $contact->email ?? $contact->phone_number,
                'icon' => 'text-blue-400',
            ];
        }

        $taskModel = app(\App\Models\AgentTask::class);
        $tasks = $taskModel
            ->where('title', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->take(5)
            ->get();

        foreach ($tasks as $task) {
            $results[] = [
                'type' => 'task',
                'label' => $task->title,
                'route' => route('tasks') . "?search={$task->id}",
                'description' => "Task #{$task->id} — " . $task->status,
                'icon' => 'text-purple-400',
            ];
        }

        $conversations = app(\App\Models\Conversation::class)
            ->whereHas('contact', function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%");
            })
            ->with('contact')
            ->take(5)
            ->get();

        foreach ($conversations as $conv) {
            $results[] = [
                'type' => 'conversation',
                'label' => "Chat: " . $conv->contact->display_name,
                'route' => route('chat.cockpit', $conv->id),
                'description' => "Last message: " . ($conv->messages->last()->body ?? 'N/A'),
                'icon' => 'text-green-400',
            ];
        }

        try {
            $aiModels = app(\App\Models\AiModel::class)
                ->where('is_active', true)
                ->where(function ($q) use ($query) {
                    $q->where('display_name', 'like', "%{$query}%")
                        ->orWhere('model_id', 'like', "%{$query}%");
                })
                ->with('provider')
                ->take(3)
                ->get();

            foreach ($aiModels as $aiModel) {
                $results[] = [
                    'type' => 'ai-model',
                    'label' => "Model: {$aiModel->display_name}",
                    'route' => route('settings'),
                    'description' => "Provider: " . ($aiModel->provider->name ?? 'Unknown') . " | " . ($aiModel->modality ?? 'text'),
                    'icon' => 'text-pink-400',
                ];
            }
        } catch (\Exception $e) {
        }

        try {
            $aiProviders = app(\App\Models\AiProvider::class)
                ->where('is_active', true)
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('slug', 'like', "%{$query}%");
                })
                ->withCount('models')
                ->take(3)
                ->get();

            foreach ($aiProviders as $aiProvider) {
                $results[] = [
                    'type' => 'ai-provider',
                    'label' => "Provider: {$aiProvider->name}",
                    'route' => route('settings'),
                    'description' => "Slug: {$aiProvider->slug} | Models: " . ($aiProvider->models_count ?? 0),
                    'icon' => 'text-cyan-400',
                ];
            }
        } catch (\Exception $e) {
        }

        return $results;
    }

    protected function searchContactsForChat(string $identifier): array
    {
        $results = [];

        $contacts = app(\App\Models\Contact::class)
            ->where('phone_number', 'like', "%{$identifier}%")
            ->orWhere('name', 'like', "%{$identifier}%")
            ->take(5)
            ->get();

        foreach ($contacts as $contact) {
            $conv = app(\App\Models\Conversation::class)
                ->where('contact_id', $contact->id)
                ->first();

            $results[] = [
                'type' => 'jump-to-chat',
                'label' => $contact->display_name,
                'route' => $conv ? route('chat.cockpit', $conv->id) : route('contacts.profile', $contact->id),
                'description' => $contact->phone_number,
                'icon' => 'text-green-400',
            ];
        }

        return $results;
    }

    public function routeToChat(int|string $identifier): void
    {
        $this->redirect(route('chat.cockpit', $identifier));
    }

    protected function searchTaskById(string $taskId): array
    {
        $results = [];

        $taskId = (int) preg_replace('/[^0-9]/', '', $taskId);

        if ($taskId > 0) {
            $task = app(\App\Models\AgentTask::class)->find($taskId);

            if ($task) {
                $results[] = [
                    'type' => 'jump-to-task',
                    'label' => $task->title,
                    'route' => route('tasks') . "?search={$taskId}",
                    'description' => "Task #{$taskId} — Status: {$task->status}",
                    'icon' => 'text-purple-400',
                ];
            } else {
                $results[] = [
                    'type' => 'jump-to-task',
                    'label' => "Task #{$taskId} (not found)",
                    'route' => route('tasks'),
                    'description' => 'No task with this ID exists.',
                    'icon' => 'text-red-400',
                ];
            }
        }

        return $results;
    }

    public function routeToTask(int $taskId): void
    {
        $this->redirect(route('tasks') . "?search={$taskId}");
    }

    protected function searchCommands(string $prefix): array
    {
        $commands = [
            'pause' => [
                'type' => 'quick-command',
                'label' => '/pause — Pause Active Missions',
                'description' => 'Toggles pause state on all active agent tasks',
                'icon' => 'text-orange-400',
                'command' => '/pause',
            ],
            'rotate' => [
                'type' => 'quick-command',
                'label' => '/rotate — Rotate Agent Personas',
                'description' => 'Cycling between configured AI personas',
                'icon' => 'text-pink-400',
                'command' => '/rotate',
            ],
            'status' => [
                'type' => 'quick-command',
                'label' => '/status — System Status',
                'description' => 'Navigate to the system monitor',
                'icon' => 'text-cyan-400',
                'command' => '/status',
                'route' => route('monitor'),
            ],
            'clear' => [
                'type' => 'quick-command',
                'label' => '/clear — Clear Search & Reset View',
                'description' => 'Close search and reset all filters',
                'icon' => 'text-gray-400',
                'command' => '/clear',
            ],
            'help' => [
                'type' => 'quick-command',
                'label' => '/help — Command Reference',
                'description' => 'View all available quick commands',
                'icon' => 'text-blue-400',
                'command' => '/help',
            ],
        ];

        if ($prefix === '') {
            return array_values($commands);
        }

        $prefix = strtolower($prefix);
        $filtered = [];

        foreach ($commands as $key => $cmd) {
            if (str_starts_with($key, $prefix) || str_starts_with($cmd['command'], '/' . $prefix)) {
                $filtered[] = $cmd;
            }
        }

        return $filtered;
    }

    public function executeQuickCommand(string $command): void
    {
        $command = strtolower(trim($command));

        switch ($command) {
            case '/pause':
                $this->dispatch('pause-all-tasks');
                $this->closeSearch();
                session()->flash('message', 'All active missions paused.');
                break;

            case '/rotate':
                $this->dispatch('rotate-personas');
                $this->closeSearch();
                session()->flash('message', 'Agent personas rotated.');
                break;

            case '/status':
                $this->redirect(route('monitor'));
                $this->closeSearch();
                break;

            case '/clear':
                $this->closeSearch();
                $this->dispatch('reset-filters');
                session()->flash('message', 'View reset.');
                break;

            case '/help':
                break;

            default:
                session()->flash('error', "Unknown command: {$command}");
                break;
        }
    }

    protected function searchMemoryVectors(string $query): array
    {
        $results = [];

        try {
            $vectorService = app(\App\Services\VectorService::class);
            $embedding = $vectorService->getEmbedding($query);
            $matches = $vectorService->search($embedding, 5);

            foreach ($matches as $match) {
                $metadata = $match['metadata'] ?? [];
                $content = $metadata['content'] ?? $match['id'] ?? 'Unknown memory';
                $entityType = $metadata['entity_type'] ?? 'global';

                $results[] = [
                    'type' => 'memory-vector',
                    'label' => substr($content, 0, 80) . (strlen($content) > 80 ? '...' : ''),
                    'route' => route('memory'),
                    'description' => "Entity: {$entityType} | Score: " . round($match['score'] ?? 0, 3),
                    'icon' => 'text-yellow-400',
                ];
            }
        } catch (\Exception $e) {
            $results[] = [
                'type' => 'memory-vector',
                'label' => 'Memory search unavailable',
                'description' => $e->getMessage(),
                'icon' => 'text-red-400',
            ];
        }

        return $results;
    }

    public function navigateToResult(int $index): void
    {
        if (!isset($this->searchResults[$index])) {
            return;
        }

        $result = $this->searchResults[$index];

        if ($result['type'] === 'quick-command' && isset($result['command'])) {
            $this->executeQuickCommand($result['command']);
            return;
        }

        if (isset($result['route'])) {
            $this->redirect($result['route']);
        }

        $this->closeSearch();
    }

    public function selectPreviousResult(): void
    {
        if (empty($this->searchResults)) {
            return;
        }
        $this->selectedResultIndex = ($this->selectedResultIndex - 1 + count($this->searchResults)) % count($this->searchResults);
    }

    public function selectNextResult(): void
    {
        if (empty($this->searchResults)) {
            return;
        }
        $this->selectedResultIndex = ($this->selectedResultIndex + 1) % count($this->searchResults);
    }

    public function toggleCompact(): void
    {
        $this->isCompact = !$this->isCompact;
        session()->put('header-is-compact', $this->isCompact);
    }

    public function toggleBlur(): void
    {
        $this->isBlurred = !$this->isBlurred;
        session()->put('header-is-blurred', $this->isBlurred);
    }

    public function cycleTheme(?string $theme = null): void
    {
        $themes = ['cyberpunk', 'matrix', 'mono'];

        if ($theme !== null) {
            if (in_array($theme, $themes, true)) {
                $this->theme = $theme;
                session()->put('header-theme', $this->theme);
            }
            return;
        }

        $currentIndex = array_search($this->theme, $themes, true);
        $nextIndex = ($currentIndex + 1) % count($themes);
        $this->theme = $themes[$nextIndex];
        session()->put('header-theme', $this->theme);
    }

    public function headerClasses(): string
    {
        $classes = ['sticky', 'top-0', 'z-50', 'border-b', 'transition-all', 'duration-300'];

        $classes[] = $this->isCompact ? 'h-12' : 'h-16';

        $classes[] = match ($this->theme) {
            'matrix' => 'bg-[#0d1f12]/90',
            'mono'   => 'bg-[#1a1a1a]/90',
            default  => 'bg-[#0b0e14]/90',
        };

        if ($this->isBlurred) {
            $classes[] = 'backdrop-blur-xl';
        } else {
            $classes[] = 'backdrop-blur-md';
        }

        $borderColor = match ($this->theme) {
            'matrix' => 'border-green-900/50',
            'mono'   => 'border-gray-700',
            default  => 'border-gray-800',
        };
        $classes[] = $borderColor;

        return implode(' ', $classes);
    }

    public function accentClasses(): string
    {
        return match ($this->theme) {
            'matrix' => 'from-green-500 to-emerald-600 text-green-400',
            'mono'   => 'from-gray-400 to-gray-600 text-gray-300',
            default  => 'from-blue-600 to-purple-600 text-blue-400',
        };
    }

    public function glowClasses(): string
    {
        return match ($this->theme) {
            'matrix' => 'shadow-green-500/20',
            'mono'   => 'shadow-gray-400/10',
            default  => 'shadow-blue-500/20',
        };
    }
}
