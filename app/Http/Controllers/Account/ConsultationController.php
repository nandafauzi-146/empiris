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
        $validServices = [
            'Tour & Wisata',
            'Event & Gathering',
            'Outbound',
            'Rental Armada',
            'Team Building',
            'Kunjungan Industri & Edukasi',
            'Pelatihan & Pengembangan SDM',
            'Hiburan & Awarding',
        ];
        $repeatConsultation = $request->filled('ulangi')
            ? $request->user()->consultations()->find($request->integer('ulangi'))
            : null;
        $requestedService = (string) $request->query('layanan', '');

        $selectedService = $repeatConsultation?->layanan
            ?? (in_array($requestedService, $validServices, true) ? $requestedService : '');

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
        $user = $request->user();

        /** @var LengthAwarePaginator<int, Consultation> $consultations */
        $consultations = $user
            ->consultations()
            ->latest('created_at')
            ->latest('id_konsultasi')
            ->paginate(10);

        $calStart = today()->subMonths(2)->startOfMonth();
        $calEnd = today()->addMonths(3)->endOfMonth();
        $calendarEvents = [];

        $projectsForCalendar = Project::query()
            ->where('id_klien', $user->getKey())
            ->whereNotNull('tgl_mulai')
            ->whereBetween('tgl_mulai', [$calStart, $calEnd])
            ->where('status', '!=', 'batal')
            ->orderBy('tgl_mulai')
            ->get(['id_proyek', 'nama', 'tgl_mulai', 'status']);

        foreach ($projectsForCalendar as $project) {
            $dateKey = $project->tgl_mulai->toDateString();
            $calendarEvents[$dateKey][] = [
                'type' => 'project',
                'status' => $project->status,
                'tone' => $project->status === 'selesai' ? 'neutral' : ($project->status === 'berjalan' ? 'rose' : 'amber'),
                'title' => $project->nama,
                'meta' => 'Proyek · '.ucfirst($project->status),
                'url' => route('account.projects.index'),
            ];
        }

        $termsForCalendar = PaymentTerm::query()
            ->with('project:id_proyek,nama')
            ->whereHas('project', fn ($query) => $query->where('id_klien', $user->getKey()))
            ->whereNotNull('jatuh_tempo')
            ->whereBetween('jatuh_tempo', [$calStart, $calEnd])
            ->orderBy('jatuh_tempo')
            ->get(['id_termin', 'id_proyek', 'nama', 'jatuh_tempo', 'status']);

        foreach ($termsForCalendar as $term) {
            $dateKey = $term->jatuh_tempo->toDateString();
            $calendarEvents[$dateKey][] = [
                'type' => 'payment',
                'status' => $term->status === 'lunas' ? 'selesai' : 'terjadwal',
                'tone' => $term->status === 'lunas' ? 'neutral' : 'rose',
                'title' => ($term->project?->nama ? $term->project->nama.' — ' : '').$term->nama,
                'meta' => $term->status === 'lunas' ? 'Termin lunas' : 'Jatuh tempo termin',
                'url' => route('account.projects.index'),
            ];
        }

        $consultationsForCalendar = $user
            ->consultations()
            ->whereNotNull('tanggal_rencana')
            ->whereBetween('tanggal_rencana', [$calStart, $calEnd])
            ->where('status', '!=', KonsultasiStatus::Batal->value)
            ->orderBy('tanggal_rencana')
            ->get(['id_konsultasi', 'nomor_konsultasi', 'layanan', 'tujuan', 'tanggal_rencana', 'status']);

        foreach ($consultationsForCalendar as $item) {
            $dateKey = $item->tanggal_rencana->toDateString();
            $calendarEvents[$dateKey][] = [
                'type' => 'consultation',
                'status' => $item->status === KonsultasiStatus::Deal ? 'selesai' : 'terjadwal',
                'tone' => 'amber',
                'title' => $item->layanan.($item->tujuan ? ' · '.$item->tujuan : ''),
                'meta' => $item->nomor_konsultasi,
                'url' => route('account.consultations.show', $item),
            ];
        }

        return view('account.consultations.index', [
            'consultations' => $consultations,
            'activeConsultationCount' => $user
                ->consultations()
                ->whereIn('status', [
                    KonsultasiStatus::Baru->value,
                    KonsultasiStatus::Dibalas->value,
                    KonsultasiStatus::Penawaran->value,
                ])
                ->count(),
            'activeProjectCount' => Project::query()
                ->where('id_klien', $user->getKey())
                ->whereIn('status', ['terjadwal', 'berjalan'])
                ->count(),
            'outstandingPaymentCount' => PaymentTerm::query()
                ->whereHas('project', fn ($query) => $query->where('id_klien', $user->getKey()))
                ->where('status', 'belum_bayar')
                ->count(),
            'calendarEvents' => $calendarEvents,
            'calendarToday' => today()->toDateString(),
            'calendarInitialMonth' => today()->format('Y-m'),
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
