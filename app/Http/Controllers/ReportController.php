<?php

namespace App\Http\Controllers;

use App\Models\Polyclinic;
use App\Models\Reservation;
use App\Support\ClinicReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request, ClinicReport $report): Response|HttpResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'polyclinic' => ['nullable', 'integer', 'exists:polyclinics,id'], 'format' => ['nullable', Rule::in(['pdf', 'xlsx'])],
        ]);
        $from = $data['from'] ?? today()->startOfMonth()->toDateString();
        $to = $data['to'] ?? today()->toDateString();
        if ($from > $to) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
        }
        $query = Reservation::with(['patient.user', 'schedule.doctor.polyclinic', 'transaction'])
            ->whereBetween('reservation_date', [$from, $to])
            ->when($data['polyclinic'] ?? null, fn ($q, $id) => $q->whereHas('schedule.doctor', fn ($d) => $d->where('polyclinic_id', $id)))
            ->orderBy('reservation_date')->orderBy('id');
        $visits = (clone $query)->get();
        if (! empty($data['format']) && $visits->isEmpty()) {
            abort(404, 'Tidak ada kunjungan untuk diunduh pada periode dan poliklinik yang dipilih.');
        }
        if (($format = $data['format'] ?? null) !== null) {
            return $this->download($report, $visits, $format, $from, $to);
        }

        $summary = $visits->groupBy(fn ($item) => $item->schedule->doctor->polyclinic->name)->map(fn ($items, $name) => [
            'name' => $name,
            ...$report->metrics($items),
        ])->values();
        $doctorSummary = $visits->groupBy(fn ($item) => $item->schedule->doctor_id)->map(fn ($items) => [
            'name' => $items->first()->schedule->doctor->name,
            'polyclinic' => $items->first()->schedule->doctor->polyclinic->name,
            ...$report->metrics($items),
        ])->values();

        return Inertia::render('Admin/Reports', ['reservations' => $query->paginate(20)->withQueryString(), 'summary' => $summary, 'doctorSummary' => $doctorSummary, 'polyclinics' => Polyclinic::orderBy('name')->get(), 'filters' => ['from' => $from, 'to' => $to, 'polyclinic' => $data['polyclinic'] ?? '']]);
    }

    /** @param Collection<int, Reservation> $visits */
    private function download(ClinicReport $report, Collection $visits, string $format, string $from, string $to): HttpResponse
    {
        if ($format === 'xlsx') {
            $content = $report->spreadsheet($report->rows($visits));
            $contentType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } else {
            $content = $report->pdf($report->lines($visits, $from, $to));
            $contentType = 'application/pdf';
        }

        return response($content, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="laporan-klinik.'.$format.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
