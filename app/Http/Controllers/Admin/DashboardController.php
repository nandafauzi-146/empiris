<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KonsultasiStatus;
use App\Http\Controllers\Controller;
use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Models\Consultation;
use App\Models\PaymentTerm;
use App\Models\Project;
use App\Models\RecommendationLog;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $hasFaqTable = Schema::hasTable('faq_chatbot');
        $hasChatLogTable = Schema::hasTable('chatbot_log');
        $hasRecLogTable = Schema::hasTable('rekomendasi_log');

        $startDate = today()->subDays(6);
        $endDate = today();
        $dailyCounts = Consultation::query()
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->selectRaw('DATE(created_at) as tanggal, COUNT(*) as total')
            ->groupBy('tanggal')
            ->pluck('total', 'tanggal');

        $sparklineDays = [];
        $maxCount = 0;

        for ($offset = 0; $offset < 7; $offset++) {
            $day = $startDate->copy()->addDays($offset);
            $count = (int) ($dailyCounts[$day->toDateString()] ?? 0);
            $maxCount = max($maxCount, $count);
            $sparklineDays[] = [
                'label' => ucfirst(mb_substr($day->locale('id')->translatedFormat('D'), 0, 3)),
                'dateLabel' => $day->locale('id')->translatedFormat('j M'),
                'count' => $count,
            ];
        }

        $plotLeft = 10.0;
        $plotWidth = 340.0;
        $plotBaseline = 66.0;
        $plotHeight = 48.0;
        $stepX = $plotWidth / 6;

        $coords = [];
        $peakIndex = 6;
        $peakCount = -1;

        foreach ($sparklineDays as $index => $entry) {
            $x = $plotLeft + ($index * $stepX);
            $y = $maxCount > 0
                ? $plotBaseline - (($entry['count'] / $maxCount) * $plotHeight)
                : $plotBaseline - 8.0;

            $coords[] = ['x' => $x, 'y' => $y];

            if ($entry['count'] >= $peakCount) {
                $peakCount = $entry['count'];
                $peakIndex = $index;
            }
        }

        $firstCoord = $coords[0];
        $lastCoord = $coords[count($coords) - 1];
        $firstX = number_format($firstCoord['x'], 2, '.', '');
        $firstY = number_format($firstCoord['y'], 2, '.', '');
        $lastX = number_format($lastCoord['x'], 2, '.', '');
        $baselineY = number_format($plotBaseline, 2, '.', '');

        $curveSegments = [];
        for ($i = 1; $i < count($coords); $i++) {
            $prev = $coords[$i - 1];
            $curr = $coords[$i];
            $midX = number_format(($prev['x'] + $curr['x']) / 2, 2, '.', '');
            $prevY = number_format($prev['y'], 2, '.', '');
            $currX = number_format($curr['x'], 2, '.', '');
            $currY = number_format($curr['y'], 2, '.', '');
            $curveSegments[] = "C {$midX},{$prevY} {$midX},{$currY} {$currX},{$currY}";
        }

        $sparklineLinePath = "M {$firstX},{$firstY} ".implode(' ', $curveSegments);
        $sparklineAreaPath = "M {$firstX},{$baselineY} L {$firstX},{$firstY} ".implode(' ', $curveSegments)." L {$lastX},{$baselineY} Z";

        $peakX = $coords[$peakIndex]['x'];
        $peakY = $coords[$peakIndex]['y'];

        $calStart = today()->subMonths(2)->startOfMonth();
        $calEnd = today()->addMonths(3)->endOfMonth();
        $calendarEvents = [];

        $projectsForCalendar = Project::query()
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
                'url' => route('admin.projects.index'),
            ];
        }

        $termsForCalendar = PaymentTerm::query()
            ->with('project:id_proyek,nama')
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
                'url' => route('admin.projects.index'),
            ];
        }

        $consultationsForCalendar = Consultation::query()
            ->whereNotNull('tanggal_rencana')
            ->whereBetween('tanggal_rencana', [$calStart, $calEnd])
            ->where('status', '!=', KonsultasiStatus::Batal->value)
            ->orderBy('tanggal_rencana')
            ->get(['id_konsultasi', 'nomor_konsultasi', 'nama', 'layanan', 'tanggal_rencana', 'status']);

        foreach ($consultationsForCalendar as $consultation) {
            $dateKey = $consultation->tanggal_rencana->toDateString();
            $calendarEvents[$dateKey][] = [
                'type' => 'consultation',
                'status' => $consultation->status === KonsultasiStatus::Deal ? 'selesai' : 'terjadwal',
                'tone' => 'amber',
                'title' => $consultation->nama.' · '.$consultation->layanan,
                'meta' => $consultation->nomor_konsultasi,
                'url' => route('admin.consultations.show', $consultation),
            ];
        }

        $activeProjectCount = Project::query()
            ->whereIn('status', ['terjadwal', 'berjalan'])
            ->count();
        $activeProjectValue = (int) Project::query()
            ->whereIn('status', ['terjadwal', 'berjalan'])
            ->sum('total_nilai');

        return view('admin.dashboard', [
            'newConsultationCount' => Consultation::query()
                ->where('status', KonsultasiStatus::Baru->value)
                ->count(),
            'activeConsultationCount' => Consultation::query()
                ->whereIn('status', [
                    KonsultasiStatus::Baru->value,
                    KonsultasiStatus::Dibalas->value,
                    KonsultasiStatus::Penawaran->value,
                ])
                ->count(),
            'totalConsultationCount' => Consultation::query()->count(),
            'weeklyConsultationCount' => array_sum(array_column($sparklineDays, 'count')),
            'activeProjectCount' => $activeProjectCount,
            'activeProjectValue' => $activeProjectValue,
            'sparklineDays' => $sparklineDays,
            'sparklineLinePath' => $sparklineLinePath,
            'sparklineAreaPath' => $sparklineAreaPath,
            'sparklinePeakX' => number_format($peakX, 2, '.', ''),
            'sparklinePeakY' => number_format($peakY, 2, '.', ''),
            'sparklinePeakCount' => $sparklineDays[$peakIndex]['count'],
            'sparklinePeakLabel' => $sparklineDays[$peakIndex]['dateLabel'],
            'calendarEvents' => $calendarEvents,
            'calendarToday' => today()->toDateString(),
            'calendarInitialMonth' => today()->format('Y-m'),
            'pendingOfferCount' => Consultation::query()
                ->where('status', KonsultasiStatus::Penawaran->value)
                ->count(),
            'needsResponseCount' => Consultation::needsAdminResponse()->count(),
            'runningProjectCount' => Project::query()->where('status', 'berjalan')->count(),
            'overduePaymentCount' => PaymentTerm::query()
                ->where('status', 'belum_bayar')
                ->whereDate('jatuh_tempo', '<', today())
                ->count(),
            'todayTasks' => Consultation::needsAdminResponse()
                ->oldest('created_at')
                ->oldest('id_konsultasi')
                ->limit(5)
                ->get(['id_konsultasi', 'nomor_konsultasi', 'nama', 'instansi']),
            'upcomingProjects' => Project::query()
                ->with('client:id,name')
                ->whereBetween('tgl_mulai', [today(), today()->addDays(7)])
                ->whereNotIn('status', ['batal', 'selesai'])
                ->orderBy('tgl_mulai')
                ->limit(5)
                ->get(),
            'recentConsultations' => Consultation::query()
                ->select([
                    'id_konsultasi',
                    'nomor_konsultasi',
                    'nama',
                    'layanan',
                    'status',
                    'updated_at',
                ])
                ->latest('updated_at')
                ->latest('id_konsultasi')
                ->limit(12)
                ->get(),
            'chatbotFaqCount' => $hasFaqTable ? ChatbotFaq::query()->count() : 0,
            'chatbotLogCount' => $hasChatLogTable ? ChatbotLog::query()->count() : 0,
            'recommendationLogCount' => $hasRecLogTable ? RecommendationLog::query()->count() : 0,
            'chatbotReady' => $hasFaqTable && $hasChatLogTable,
        ]);
    }
}
