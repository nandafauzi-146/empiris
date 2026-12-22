@php
    $initialToasts = [];

    $sessionToast = session('toast');
    if (is_array($sessionToast)) {
        if (isset($sessionToast['message'])) {
            $initialToasts[] = $sessionToast;
        } else {
            foreach ($sessionToast as $toastItem) {
                if (is_array($toastItem) && isset($toastItem['message'])) {
                    $initialToasts[] = $toastItem;
                }
            }
        }
    }

    if (session('status') && is_string(session('status'))) {
        $statusText = session('status');
        $lowerStatus = mb_strtolower($statusText);
        $isOtpOrInfo = str_contains($lowerStatus, 'otp') && ! str_contains($lowerStatus, 'berhasil');

        $initialToasts[] = [
            'type' => $isOtpOrInfo ? 'info' : 'success',
            'title' => $isOtpOrInfo ? 'Kode OTP terkirim' : 'Berhasil',
            'message' => $statusText,
        ];
    }

    if (session('error') && is_string(session('error'))) {
        $initialToasts[] = [
            'type' => 'error',
            'title' => 'Terjadi kesalahan',
            'message' => session('error'),
        ];
    } elseif (isset($errors) && $errors->any()) {
        $initialToasts[] = [
            'type' => 'error',
            'title' => 'Periksa kembali data Anda',
            'message' => $errors->first(),
        ];
    }

    $currentUser = auth()->user();
    if ($currentUser instanceof \App\Models\User) {
        if ($currentUser->role === \App\Enums\UserRole::Admin) {
            $latestIncoming = \App\Models\ConsultationReply::query()
                ->with(['consultation', 'sender'])
                ->where('created_at', '>=', now()->subMinutes(15))
                ->whereHas('sender', fn ($q) => $q->where('role', '!=', \App\Enums\UserRole::Admin->value))
                ->latest('id_balasan')
                ->first();

            $activeRouteConsultation = request()->route('consultation');
            $activeConsultationId = $activeRouteConsultation instanceof \App\Models\Consultation
                ? $activeRouteConsultation->getKey()
                : (is_numeric($activeRouteConsultation) ? (int) $activeRouteConsultation : null);

            if (
                $latestIncoming !== null
                && $latestIncoming->consultation !== null
                && ! (request()->routeIs('admin.consultations.show') && $activeConsultationId === $latestIncoming->id_konsultasi)
            ) {
                $initialToasts[] = [
                    'id' => 'reply-'.$latestIncoming->getKey(),
                    'type' => 'message',
                    'title' => 'Pesan baru · '.$latestIncoming->consultation->nama,
                    'message' => \Illuminate\Support\Str::limit($latestIncoming->pesan, 84),
                    'href' => route('admin.consultations.show', $latestIncoming->consultation),
                ];
            }
        } elseif ($currentUser->role === \App\Enums\UserRole::Klien) {
            $latestAdminReply = \App\Models\ConsultationReply::query()
                ->with(['consultation', 'sender'])
                ->where('created_at', '>=', now()->subMinutes(15))
                ->whereHas('consultation', fn ($q) => $q->where('id_klien', $currentUser->getKey()))
                ->whereHas('sender', fn ($q) => $q->where('role', \App\Enums\UserRole::Admin->value))
                ->latest('id_balasan')
                ->first();

            $activeRouteConsultation = request()->route('consultation');
            $activeConsultationId = $activeRouteConsultation instanceof \App\Models\Consultation
                ? $activeRouteConsultation->getKey()
                : (is_numeric($activeRouteConsultation) ? (int) $activeRouteConsultation : null);

            if (
                $latestAdminReply !== null
                && $latestAdminReply->consultation !== null
                && ! (request()->routeIs('account.consultations.show') && $activeConsultationId === $latestAdminReply->id_konsultasi)
            ) {
                $initialToasts[] = [
                    'id' => 'reply-'.$latestAdminReply->getKey(),
                    'type' => 'message',
                    'title' => 'Balasan Tim Empirise',
                    'message' => \Illuminate\Support\Str::limit($latestAdminReply->pesan, 84),
                    'href' => route('account.consultations.show', $latestAdminReply->consultation),
                ];
            }
        }
    }
@endphp

<div
    class="empirise-toast-stack"
    data-toast-stack
    data-initial-toasts='@json($initialToasts)'
    aria-live="polite"
    aria-atomic="false"
></div>
