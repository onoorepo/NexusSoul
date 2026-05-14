<?php

namespace App\Livewire\Traits;

use Livewire\Component;

trait HasSearch
{
    // Search state
    public bool $searchOpen = false;
    public string $searchQuery = '';
    public array $searchResults = [];
    public int $selectedResultIndex = 0;

    // UI toggle state
    public bool $isCompact = false;
    public bool $isBlurred = false;
    public string $theme = 'cyberpunk';

    /**
     * Resolve trait method name conflicts when a component also defines mount().
     * Components using this trait should call $this->mountSearchState() from their mount().
     */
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

    /**
     * Livewire event listener for CMD+K / Ctrl+K shortcut.
     * Registered via Alpine.js window-level keydown and forwarded to Livewire.
     */
    public function openSearch(): void
    {
        $this->searchOpen = true;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
    }

    /**
     * Close the search overlay.
     */
    public function closeSearch(): void
    {
        $this->searchOpen = false;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
    }

    /**
     * React to every keystroke in the search input.
     * Parses the query, determines type, and populates results.
     */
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

    /**
     * Parse the search query and return structured results.
     * Priority order: @mention, #task, /command, mem:, general search.
     *
     * @return array<int, array{type: string, label: string, route: string, description?: string, icon?: string}>
     */
    protected function parseSearchQuery(string $query): array
    {
        $query = trim($query);

        // 1. @username — Jump to Chat
        if (preg_match('/^@(.+)$/i', $query, $matches)) {
            return $this->searchContactsForChat($matches[1]);
        }

        // 2. #task-id or task:id — Jump to Task
        if (preg_match('/^(?:#|task:)(.+)$/i', $query, $matches)) {
            return $this->searchTaskById($matches[1]);
        }

        // 3. /command — Quick Command Execution
        if (preg_match('/^\/(\w+)/', $query, $matches)) {
            return $this->searchCommands($matches[1]);
        }

        // 4. mem: or memory: — Memory Vector Search
        if (preg_match('/^(?:mem:|memory:)\s*(.+)$/i', $query, $matches)) {
            return $this->searchMemoryVectors($matches[1]);
        }

        // 5. General semantic / global search
        return $this->handleSearch($query);
    }

    /**
     * Handle general semantic search across all indexed content.
     *
     * @return array<int, array{type: string, label: string, route: string, description?: string, icon?: string}>
     */
    public function handleSearch(string $query): array
    {
        // Build a global search result set — extendable by other Livewire components
        // that hook into this via events or by overriding.
        $results = [];

        // Search contacts by name or phone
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

        // Search tasks by title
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

        // Search conversations by contact name (cross-reference)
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

        return $results;
    }

    /**
     * Search contacts for the @mention / jump-to-chat feature.
     *
     * @return array<int, array{type: string, label: string, route: string, description?: string, icon?: string}>
     */
    protected function searchContactsForChat(string $identifier): array
    {
        $results = [];

        // Match by phone number or name
        $contacts = app(\App\Models\Contact::class)
            ->where('phone_number', 'like', "%{$identifier}%")
            ->orWhere('name', 'like', "%{$identifier}%")
            ->take(5)
            ->get();

        foreach ($contacts as $contact) {
            // Find conversation if exists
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

    /**
     * Route to a specific chat conversation by ID.
     */
    public function routeToChat(int|string $identifier): void
    {
        // If a conversation ID is given directly, use it; otherwise search.
        $this->redirect(route('chat.cockpit', $identifier));
    }

    /**
     * Search for a task by ID for the #task / jump-to-task feature.
     *
     * @return array<int, array{type: string, label: string, route: string, description?: string, icon?: string}>
     */
    protected function searchTaskById(string $taskId): array
    {
        $results = [];

        // Clean up the input — allow plain numbers or "task:" prefix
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

    /**
     * Route to a specific task by ID.
     */
    public function routeToTask(int $taskId): void
    {
        $this->redirect(route('tasks') . "?search={$taskId}");
    }

    /**
     * Search available quick commands based on prefix.
     *
     * @return array<int, array{type: string, label: string, route: string, description?: string, icon?: string, command?: string}>
     */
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

    /**
     * Execute a quick command by name.
     */
    public function executeQuickCommand(string $command): void
    {
        $command = strtolower(trim($command));

        switch ($command) {
            case '/pause':
                // Dispatch event to pause all active tasks
                $this->dispatch('pause-all-tasks');
                $this->closeSearch();
                session()->flash('message', '⏸️ All active missions paused.');
                break;

            case '/rotate':
                // Dispatch event to rotate personas
                $this->dispatch('rotate-personas');
                $this->closeSearch();
                session()->flash('message', '🔄 Agent personas rotated.');
                break;

            case '/status':
                $this->redirect(route('monitor'));
                $this->closeSearch();
                break;

            case '/clear':
                $this->closeSearch();
                $this->dispatch('reset-filters');
                session()->flash('message', '✨ View reset.');
                break;

            case '/help':
                // Stay in search; results already show all commands
                break;

            default:
                session()->flash('error', "Unknown command: {$command}");
                break;
        }
    }

    /**
     * Search memory vectors via Pinecone / VectorService.
     *
     * @return array<int, array{type: string, label: string, route: string, description?: string, icon?: string}>
     */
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

    /**
     * Navigate to the selected search result.
     */
    public function navigateToResult(int $index): void
    {
        if (!isset($this->searchResults[$index])) {
            return;
        }

        $result = $this->searchResults[$index];

        // Handle quick commands
        if ($result['type'] === 'quick-command' && isset($result['command'])) {
            $this->executeQuickCommand($result['command']);
            return;
        }

        // Navigate via route
        if (isset($result['route'])) {
            $this->redirect($result['route']);
        }

        $this->closeSearch();
    }

    /**
     * Select the next / previous search result with arrow keys.
     */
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

    // ──────────────────────────────────────────────
    //  UI Toggle Methods
    // ──────────────────────────────────────────────

    /**
     * Toggle compact header view.
     */
    public function toggleCompact(): void
    {
        $this->isCompact = !$this->isCompact;
        session()->put('header-is-compact', $this->isCompact);
    }

    /**
     * Toggle privacy / blur mode.
     */
    public function toggleBlur(): void
    {
        $this->isBlurred = !$this->isBlurred;
        session()->put('header-is-blurred', $this->isBlurred);
    }

    /**
     * Cycle through available themes.
     */
    public function cycleTheme(): void
    {
        $themes = ['cyberpunk', 'matrix', 'mono'];
        $currentIndex = array_search($this->theme, $themes, true);
        $nextIndex = ($currentIndex + 1) % count($themes);
        $this->theme = $themes[$nextIndex];
        session()->put('header-theme', $this->theme);
    }

    /**
     * Helper: get the CSS class string for the header based on current toggle state.
     */
    public function headerClasses(): string
    {
        $classes = ['sticky', 'top-0', 'z-50', 'border-b', 'transition-all', 'duration-300'];

        // Height
        $classes[] = $this->isCompact ? 'h-12' : 'h-16';

        // Background (always dark base, theme variations)
        $classes[] = match ($this->theme) {
            'matrix' => 'bg-[#0d1f12]/90',
            'mono'   => 'bg-[#1a1a1a]/90',
            default  => 'bg-[#0b0e14]/90',
        };

        // Blur
        if ($this->isBlurred) {
            $classes[] = 'backdrop-blur-xl';
        } else {
            $classes[] = 'backdrop-blur-md';
        }

        // Border color
        $borderColor = match ($this->theme) {
            'matrix' => 'border-green-900/50',
            'mono'   => 'border-gray-700',
            default  => 'border-gray-800',
        };
        $classes[] = $borderColor;

        return implode(' ', $classes);
    }

    /**
     * Helper: get the accent color classes for the current theme.
     */
    public function accentClasses(): string
    {
        return match ($this->theme) {
            'matrix' => 'from-green-500 to-emerald-600 text-green-400',
            'mono'   => 'from-gray-400 to-gray-600 text-gray-300',
            default  => 'from-blue-600 to-purple-600 text-blue-400',
        };
    }

    /**
     * Helper: shadow / glow for the current theme.
     */
    public function glowClasses(): string
    {
        return match ($this->theme) {
            'matrix' => 'shadow-green-500/20',
            'mono'   => 'shadow-gray-400/10',
            default  => 'shadow-blue-500/20',
        };
    }
}