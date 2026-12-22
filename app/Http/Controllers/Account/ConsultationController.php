<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\KonsultasiStatus;
use App\Enums\PenawaranStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConsultationRequest;
use App\Jobs\SendConsultationNotification;
use App\Models\Consultation;
use App\Models\EmailLog;
use App\Models\PaymentTerm;
use App\Models\Penawaran;
use App\Models\Project;
use App\Models\User;
use App\Services\PenawaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function beginFromRecommendation(Request $request): RedirectResponse
    {
        $payload = $this->validateRecommendationOrderPayload($request->all());
        $user = $request->user();

        abort_if($user?->role === UserRole::Admin, 403);

        if (! $user) {
            $request->session()->put('pending_action', [
                'type' => 'pesan',
                'payload' => $payload,
            ]);

            return to_route('login')
                ->with('status', 'Silakan masuk atau daftar untuk melanjutkan rencana konsultasi Anda.');
        }

        if (! $user->hasVerifiedEmail()) {
            $request->session()->put('pending_action', [
                'type' => 'pesan',
                'payload' => $payload,
            ]);

            return to_route('verification.notice');
        }

        return $this->createRecommendationOrder($request, $user, $payload);
    }

    public function resumeRecommendationOrder(Request $request): View|RedirectResponse
    {
        $pendingAction = $request->session()->get('pending_action');

        if (
            ! is_array($pendingAction)
            || ($pendingAction['type'] ?? null) !== 'pesan'
            || ! is_array($pendingAction['payload'] ?? null)
        ) {
            return to_route('account.consultations.index')
                ->with('status', 'Tidak ada rencana konsultasi yang menunggu untuk dilanjutkan.');
        }

        return view('account.consultations.resume');
    }

    public function storeRecommendationOrder(Request $request): RedirectResponse
    {
        $pendingAction = $request->session()->get('pending_action');

        if (
            ! is_array($pendingAction)
            || ($pendingAction['type'] ?? null) !== 'pesan'
            || ! is_array($pendingAction['payload'] ?? null)
        ) {
            return to_route('account.consultations.index')
                ->with('status', 'Tidak ada rencana konsultasi yang menunggu untuk dilanjutkan.');
        }

        $payload = $this->validateRecommendationOrderPayload($pendingAction['payload']);
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === UserRole::Klien && $user->hasVerifiedEmail(), 403);

        return $this->createRecommendationOrder($request, $user, $payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validateRecommendationOrderPayload(array $data): array
    {
        return Validator::make($data, [
            'cerita' => ['required', 'string', 'min:10', 'max:1500'],
            'layanan' => [
                'required',
                Rule::in([
                    'Tour & Wisata',
                    'Event & Gathering',
                    'Outbound',
                    'Rental Armada',
                    'Team Building',
                    'Kunjungan Industri & Edukasi',
                    'Pelatihan & Pengembangan SDM',
                    'Hiburan & Awarding',
                ]),
            ],
            'tipe_klien' => ['nullable', Rule::in(['korporat', 'kampus', 'instansi', 'umum'])],
            'tujuan' => ['nullable', 'string', 'max:255'],
            'durasi_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'tanggal_rencana' => ['nullable', 'date'],
            'minat' => ['nullable', 'string', 'max:1000'],
        ], [
            'cerita.required' => 'Cerita kebutuhan wajib diisi.',
            'cerita.min' => 'Cerita minimal 10 karakter.',
            'cerita.max' => 'Cerita maksimal 1500 karakter.',
            'layanan.required' => 'Pilih kebutuhan kegiatan Anda.',
            'layanan.in' => 'Pilih salah satu layanan yang tersedia.',
            'tanggal_rencana.date' => 'Masukkan tanggal rencana yang valid.',
        ])->validate();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createRecommendationOrder(Request $request, User $user, array $payload): RedirectResponse
    {
        $adminEmail = config('services.empirise.admin_email');

        $consultation = DB::transaction(function () use ($user, $payload, $adminEmail): Consultation {
            $consultation = $user->consultations()->create([
                'nomor_konsultasi' => 'KON-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'nama' => $user->name,
                'email' => $user->email,
                'telepon' => $user->phone ?: '—',
                'tipe_klien' => $payload['tipe_klien'] ?? null,
                'layanan' => $payload['layanan'],
                'tujuan' => $payload['tujuan'] ?? null,
                'durasi_hari' => $payload['durasi_hari'] ?? null,
                'tanggal_rencana' => $payload['tanggal_rencana'] ?? null,
                'minat' => $payload['minat'] ?? null,
                'cerita_kebutuhan' => $payload['cerita'],
                'status' => KonsultasiStatus::Baru,
            ]);

            $consultation->replies()->create([
                'id_pengirim' => $user->getKey(),
                'pesan' => $payload['cerita'],
            ]);

            $consultation->emailLogs()->createMany([
                [
                    'jenis' => 'konfirmasi_klien',
                    'ke_email' => $consultation->email,
                    'subjek' => 'Konsultasi Anda sudah kami terima',
                ],
                [
                    'jenis' => 'notifikasi_admin',
                    'ke_email' => $adminEmail,
                    'subjek' => 'Konsultasi baru dari '.$consultation->nama,
                ],
            ]);

            return $consultation;
        });

        $request->session()->forget('pending_action');

        $consultation->emailLogs()->each(function (EmailLog $emailLog): void {
            SendConsultationNotification::dispatch($emailLog->getKey());
        });

        return to_route('account.consultations.show', $consultation)
            ->with('status', 'Konsultasi Anda sudah dibuat. Anda dapat melanjutkan percakapan di halaman ini.');
    }

    public function create(Request $request): View
    {
        $repeatConsultation = $request->filled('ulangi')
            ? $request->user()->consultations()->find($request->integer('ulangi'))
            : null;

        $selectedService = $repeatConsultation?->layanan
            ?? ($request->query('layanan') === 'Rental Armada' ? 'Rental Armada' : '');

        return view('account.consultations.create', [
            'selectedService' => $selectedService,
            'repeatConsultation' => $repeatConsultation,
        ]);
    }

    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $adminEmail = config('services.empirise.admin_email');
        $user = $request->user();

        $consultation = DB::transaction(function () use ($user, $validated, $adminEmail): Consultation {
            $consultation = Consultation::create([
                ...$validated,
                // R1: id_klien selalu dari Auth::user(), tidak pernah dari input
                'id_klien' => $user->getAuthIdentifier(),
                'nomor_konsultasi' => 'KON-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'status' => KonsultasiStatus::Baru,
            ]);

            $consultation->emailLogs()->createMany([
                [
                    'jenis' => 'konfirmasi_klien',
                    'ke_email' => $consultation->email,
                    'subjek' => 'Konsultasi Anda sudah kami terima',
                ],
                [
                    'jenis' => 'notifikasi_admin',
                    'ke_email' => $adminEmail,
                    'subjek' => 'Konsultasi baru dari '.$consultation->nama,
                ],
            ]);

            return $consultation;
        });

        $consultation->emailLogs()->each(function (EmailLog $emailLog): void {
            SendConsultationNotification::dispatch($emailLog->getKey());
        });

        return to_route('account.consultations.show', $consultation)
            ->with('status', 'Konsultasi berhasil dikirim. Tim kami akan meninjau dan menghubungi Anda melalui email.');
    }

    public function index(Request $request): View
    {
        /** @var LengthAwarePaginator<int, Consultation> $consultations */
        $consultations = $request->user()
            ->consultations()
            ->latest('created_at')
            ->latest('id_konsultasi')
            ->paginate(10);

        return view('account.consultations.index', [
            'consultations' => $consultations,
            'activeConsultationCount' => $request->user()
                ->consultations()
                ->whereIn('status', [
                    KonsultasiStatus::Baru->value,
                    KonsultasiStatus::Dibalas->value,
                    KonsultasiStatus::Penawaran->value,
                ])
                ->count(),
            'activeProjectCount' => Project::query()
                ->where('id_klien', $request->user()->getKey())
                ->whereIn('status', ['terjadwal', 'berjalan'])
                ->count(),
            'outstandingPaymentCount' => PaymentTerm::query()
                ->whereHas('project', fn ($query) => $query->where('id_klien', $request->user()->getKey()))
                ->where('status', 'belum_bayar')
                ->count(),
        ]);
    }

    public function show(Request $request, Consultation $consultation): View
    {
        $ownedConsultation = $request->user()
            ->consultations()
            ->findOrFail($consultation->getKey());
        $replies = $ownedConsultation->replies()
            ->reorder()
            ->orderByDesc('created_at')
            ->orderByDesc('id_balasan')
            ->with('sender')
            ->paginate(20);
        $replies->setCollection($replies->getCollection()->reverse()->values());

        return view('account.consultations.show', [
            'consultation' => $ownedConsultation,
            'replies' => $replies,
            'offers' => $ownedConsultation->offers()
                ->where('status', '!=', PenawaranStatus::Draft)
                ->with(['details', 'days', 'photos'])
                ->get(),
            'project' => $ownedConsultation->project()->first(),
        ]);
    }

    public function downloadOfferPdf(Request $request, Penawaran $offer, PenawaranService $service): Response
    {
        $ownedOffer = Penawaran::query()
            ->whereHas('consultation', fn ($query) => $query->where('id_klien', $request->user()->getKey()))
            ->where('status', '!=', PenawaranStatus::Draft)
            ->findOrFail($offer->getKey());
        Gate::authorize('view', $ownedOffer);

        $ownedOffer->load(['consultation', 'details', 'days', 'photos']);
        $service->recordAccess($ownedOffer, 'unduh_pdf', $request->user(), null, $request->ip());
        $pdf = Pdf::loadView('pdf.proposal', ['offer' => $ownedOffer, 'isPdf' => true, 'mode' => 'pdf']);
        $filename = 'Proposal-'.Str::slug($ownedOffer->consultation->nomor_konsultasi).'-V'.$ownedOffer->versi.'.pdf';

        return $pdf->download($filename);
    }

    public function cancel(Request $request, Consultation $consultation): RedirectResponse
    {
        $client = $request->user();
        $ownedConsultation = $client->consultations()->findOrFail($consultation->getKey());

        DB::transaction(function () use ($client, $ownedConsultation): void {
            $lockedConsultation = Consultation::query()
                ->lockForUpdate()
                ->findOrFail($ownedConsultation->getKey());

            abort_unless($client->can('batal', $lockedConsultation), 403);

            $lockedConsultation->update([
                'status' => KonsultasiStatus::Batal,
            ]);
        });

        return to_route('account.consultations.show', $ownedConsultation)
            ->with('status', 'Konsultasi berhasil dibatalkan.');
    }
}
