<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Models\RecommendationLog;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function index(): View
    {
        $hasFaqTable = Schema::hasTable('faq_chatbot');
        $hasChatLogTable = Schema::hasTable('chatbot_log');
        $hasRecLogTable = Schema::hasTable('rekomendasi_log');

        $faqs = $hasFaqTable
            ? ChatbotFaq::query()->latest('id_faq')->get()
            : collect();

        $chatLogs = $hasChatLogTable
            ? ChatbotLog::query()
                ->with('client:id,name')
                ->latest('id_log')
                ->paginate(10, ['*'], 'chat_page')
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 10, 1, ['pageName' => 'chat_page']);

        $recommendationLogs = $hasRecLogTable
            ? RecommendationLog::query()
                ->latest('id_log')
                ->paginate(10, ['*'], 'rec_page')
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 10, 1, ['pageName' => 'rec_page']);

        return view('admin.chatbot.index', [
            'faqs' => $faqs,
            'chatLogs' => $chatLogs,
            'recommendationLogs' => $recommendationLogs,
            'tablesReady' => $hasFaqTable && $hasChatLogTable,
        ]);
    }

    public function storeFaq(Request $request, AdminAuditLogger $auditLogger): RedirectResponse
    {
        if (! Schema::hasTable('faq_chatbot')) {
            return to_route('admin.chatbot.index')
                ->with('error', 'Tabel basis pengetahuan belum tersedia. Jalankan migrasi terlebih dahulu.');
        }

        $validated = $request->validate([
            'kata_kunci' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string', 'max:2000'],
        ], [
            'kata_kunci.required' => 'Kata kunci wajib diisi.',
            'kata_kunci.max' => 'Kata kunci maksimal 255 karakter.',
            'jawaban.required' => 'Jawaban wajib diisi.',
            'jawaban.max' => 'Jawaban maksimal 2000 karakter.',
        ]);

        $keywords = collect(preg_split('/[\s,]+/', mb_strtolower(trim($validated['kata_kunci']))))
            ->filter(fn (?string $word): bool => is_string($word) && $word !== '')
            ->unique()
            ->values()
            ->all();

        if ($keywords === []) {
            return back()
                ->withInput()
                ->withErrors(['kata_kunci' => 'Masukkan minimal satu kata kunci yang valid.']);
        }

        $faq = ChatbotFaq::query()->create([
            'kata_kunci' => $keywords,
            'pertanyaan' => implode(', ', $keywords),
            'jawaban' => trim($validated['jawaban']),
            'aktif' => true,
        ]);

        $admin = $request->user();
        if ($admin instanceof User) {
            $auditLogger->record(
                $admin,
                'faq_chatbot_ditambah',
                'faq_chatbot',
                (int) $faq->id_faq,
                null,
                ['kata_kunci' => $keywords],
            );
        }

        return to_route('admin.chatbot.index')
            ->with('status', 'Basis pengetahuan chatbot berhasil ditambahkan.');
    }

    public function destroyFaq(Request $request, ChatbotFaq $faq, AdminAuditLogger $auditLogger): RedirectResponse
    {
        $before = ['kata_kunci' => $faq->kata_kunci];
        $faqId = (int) $faq->id_faq;
        $faq->delete();

        $admin = $request->user();
        if ($admin instanceof User) {
            $auditLogger->record(
                $admin,
                'faq_chatbot_dihapus',
                'faq_chatbot',
                $faqId,
                $before,
                null,
            );
        }

        return to_route('admin.chatbot.index')
            ->with('status', 'Entri basis pengetahuan berhasil dihapus.');
    }
}
