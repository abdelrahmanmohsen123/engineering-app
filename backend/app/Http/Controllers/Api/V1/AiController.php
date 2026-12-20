<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Services\AiAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function chat(Request $request, AiAssistantService $ai): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $result = $ai->chat(
            $request->user(),
            $validated['message'],
            $validated['conversation_id'] ?? null
        );

        return response()->json($result);
    }

    public function conversations(Request $request): JsonResponse
    {
        $items = AiConversation::where('user_id', $request->user()->id)
            ->with(['messages' => fn ($q) => $q->latest()->limit(20)])
            ->latest()
            ->limit(20)
            ->get();

        return response()->json(['data' => $items]);
    }
}
