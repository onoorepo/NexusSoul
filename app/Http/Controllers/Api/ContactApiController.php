<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ContactHubService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ContactApiController extends Controller
{
    public function __construct(protected ContactHubService $hub) {}

    /**
     * Composite: Get complete profile.
     */
    public function profile(int $id): JsonResponse
    {
        return response()->json($this->hub->getCompleteProfile($id));
    }

    /**
     * Composite: Get agent context.
     */
    public function agentContext(int $id, Request $request): JsonResponse
    {
        return response()->json($this->hub->getAgentContext($id, $request->query('q')));
    }

    /**
     * Atomic: Basic Info
     */
    public function info(int $id): JsonResponse
    {
        return response()->json($this->hub->getBasicInfo($id));
    }

    /**
     * Atomic: Memories
     */
    public function memories(int $id, Request $request): JsonResponse
    {
        return response()->json($this->hub->getMemories($id, $request->query('q')));
    }

    /**
     * Atomic: Rules
     */
    public function rules(int $id): JsonResponse
    {
        return response()->json($this->hub->getRules($id));
    }

    /**
     * Atomic: Notes
     */
    public function notes(int $id): JsonResponse
    {
        return response()->json($this->hub->getNotes($id));
    }

    /**
     * Actions: Update Attribute
     */
    public function updateAttribute(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'key' => 'required|string',
            'value' => 'required'
        ]);

        $contact = $this->hub->updateAttribute($id, $request->key, $request->value);
        return response()->json(['message' => 'Attribute updated', 'contact' => $contact]);
    }

    /**
     * Actions: Memorize
     */
    public function memorize(int $id, Request $request): JsonResponse
    {
        $request->validate(['text' => 'required|string']);
        $success = $this->hub->upsertMemory($id, $request->text, $request->get('metadata', []));
        
        return response()->json([
            'success' => $success,
            'message' => $success ? 'Memory stored' : 'Failed to store memory'
        ]);
    }

    /**
     * Actions: Append Note/Rule
     */
    public function append(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:note,rule',
            'content' => 'required|string'
        ]);

        if ($request->type === 'note') {
            $item = $this->hub->appendNote($id, $request->content);
        } else {
            $item = $this->hub->appendRule($id, $request->content, $request->get('priority', 0));
        }

        return response()->json(['message' => 'Item appended', 'item' => $item]);
    }
}
