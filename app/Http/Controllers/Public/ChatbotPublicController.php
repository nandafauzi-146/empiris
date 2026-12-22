<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ChatbotLog;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ChatbotPublicController extends Controller
{
    public function __invoke(Request $request, ChatbotService $chatbot): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:500'],
        ], [
            'message.required' => 'Pesan wajib diisi.',
            'message.max' => 'Pesan maksimal 500 karakter.',
        ]);

        $startedAt = hrtime(true);
        $result = $chatbot->chat(
            userMessage: $validated['message'],
            history: $validated['history'] ?? [],
        );
        $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        try {
            if (Schema::hasTable('chatbot_log')) {
                $user = $request->user();
                ChatbotLog::query()->create([
                    'mode' => $user !== null ? 'klien' : 'publik',
                    'id_klien' => $user?->getKey(),
                    'ringkasan_pertanyaan' => mb_substr(trim(strip_tags($validated['message'])), 0, 255),
                    'terjawab' => (bool) ($result['answered'] ?? false),
                    'status' => ($result['answered'] ?? false) ? 'ok' : 'fallback',
                    'latensi_ms' => max(0, $latencyMs),
                ]);
            }
        } catch (\Throwable) {
            // Keep public chat responsive if logging fails.
        }

        return response()->json([
            'reply' => $result['reply'],
            'answered' => $result['answered'],
        ]);
    }
}
