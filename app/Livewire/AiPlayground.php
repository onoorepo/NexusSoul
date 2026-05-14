<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Services\AiHubOrchestratorService;
use App\Services\AiResponseTransformer;
use App\Services\AiModelSyncService;
use Illuminate\Support\Facades\Log;

class AiPlayground extends Component
{
    // UI State
    public string $prompt = '';
    public array $messages = []; // for chat history
    public string $selectedProvider = '';
    public string $selectedModel = '';
    public string $selectedChain = '';
    public array $availableProviders = [];
    public array $availableModels = [];
    public array $comparisonTargets = []; // e.g., ['openai:gpt-4o', 'anthropic:claude-3']
    public array $comparisonResults = [];
    public bool $compareMode = false;
    public string $outputFormat = 'raw';
    public string $result = '';
    public bool $loading = false;
    public string $error = '';

    // Options
    public float $temperature = 0.7;
    public int $maxTokens = 2048;

    // Injected services
    private AiHubOrchestratorService $orchestrator;
    private AiModelSyncService $syncService;

    public function mount(AiHubOrchestratorService $orchestrator, AiModelSyncService $syncService)
    {
        $this->orchestrator = $orchestrator;
        $this->syncService = $syncService;

        // Load providers from config
        $providers = config('ai-hub.providers', []);
        $this->availableProviders = collect($providers)->map(function ($class, $slug) {
            try {
                $name = (new $class(''))->getName();
            } catch (\Throwable $e) {
                $name = ucfirst($slug);
            }
            return ['slug' => $slug, 'name' => $name];
        })->values()->toArray();

        // Set defaults
        $this->selectedProvider = config('ai-hub.default_provider', 'google_gemini');
        $this->loadModelsForProvider($this->selectedProvider);
        if (!empty($this->availableModels)) {
            $this->selectedModel = $this->availableModels[0]['id'] ?? '';
        }
    }

    public function updatedSelectedProvider(string $provider)
    {
        $this->loadModelsForProvider($provider);
        $this->selectedModel = $this->availableModels[0]['id'] ?? '';
    }

    public function loadModelsForProvider(string $provider): void
    {
        $config = config("ai-hub.providers.{$provider}");
        if (!$config) {
            $this->availableModels = [];
            return;
        }
        // Try to get models via provider's default list without API key
        try {
            $tmp = new \ReflectionClass($config);
            $instance = $tmp->newInstanceWithoutConstructor();
            if (method_exists($instance, 'getDefaultModels')) {
                $models = $instance->getDefaultModels();
                $this->availableModels = $models;
                return;
            }
        } catch (\ReflectionException $e) {}
        $this->availableModels = [];
    }

    public function generate()
    {
        $this->loading = true;
        $this->error = '';
        $this->result = '';

        try {
            $messages = [];
            if (trim($this->prompt) !== '') {
                $messages[] = ['role' => 'user', 'content' => trim($this->prompt)];
            }
            // Append any prior messages if needed (simplified)

            $response = $this->orchestrator->execute(
                $messages,
                $this->selectedProvider,
                $this->selectedModel,
                $this->selectedChain ?: null,
                [
                    'temperature' => $this->temperature,
                    'max_tokens' => $this->maxTokens,
                ]
            );

            if ($response->isSuccess()) {
                $transformer = new AiResponseTransformer();
                $transformed = $transformer->transform($response, $this->outputFormat);
                if (is_string($transformed)) {
                    $this->result = $transformed;
                } else {
                    $this->result = json_encode($transformed, JSON_PRETTY_PRINT);
                }
            } else {
                $this->error = $response->error ?? 'Unknown error';
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            Log::error('AiPlayground error: ' . $e->getMessage());
        } finally {
            $this->loading = false;
        }
    }

    public function compare()
    {
        $this->loading = true;
        $this->error = '';
        $this->comparisonResults = [];

        try {
            $results = $this->orchestrator->executeMultiModel($this->prompt, $this->comparisonTargets, [
                'temperature' => $this->temperature,
                'max_tokens' => $this->maxTokens,
            ]);
            $this->comparisonResults = $results;
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
        } finally {
            $this->loading = false;
        }
    }

    public function addComparisonTarget()
    {
        if ($this->selectedProvider && $this->selectedModel) {
            $target = "{$this->selectedProvider}:{$this->selectedModel}";
            if (!in_array($target, $this->comparisonTargets)) {
                $this->comparisonTargets[] = $target;
            }
        }
    }

    public function removeComparisonTarget(string $target)
    {
        $this->comparisonTargets = array_filter($this->comparisonTargets, fn($t) => $t !== $target);
    }

    public function syncModels()
    {
        // Initialize services if not already done (handles edge cases)
        if (!isset($this->syncService)) {
            $this->syncService = app(AiModelSyncService::class);
        }
        if (!isset($this->orchestrator)) {
            $this->orchestrator = app(AiHubOrchestratorService::class);
        }
        
        $this->syncService->syncAllProviders();
        $this->dispatch('showToast', message: 'Model sync started', type: 'success');
    }

    public function render()
    {
        return view('livewire.ai-playground', [
            'providers' => $this->availableProviders,
            'models' => $this->availableModels,
        ]);
    }
}
