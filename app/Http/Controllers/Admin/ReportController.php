<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Support\AuditLogger;
use App\Domain\Support\SettingsService;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Laporan booking, pembayaran, dan refund dengan ekspor PDF, Excel (XLSX), dan CSV. */
class ReportController extends Controller
{
    public const TYPES = ['bookings' => 'Laporan Booking', 'payments' => 'Laporan Pembayaran', 'refunds' => 'Laporan Refund'];

    public function index(Request $request)
    {
        [$type, $headers, $rows, $from, $to] = $this->build($request);

        return view('reports.index', ['type' => $type, 'types' => self::TYPES, 'headers' => $headers, 'rows' => $rows->take(200), 'total' => $rows->count(), 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request, SettingsService $settings)
    {
        $request->validate(['format' => ['required', 'in:csv,xlsx,pdf']]);
        [$type, $headers, $rows, $from, $to] = $this->build($request);
        $name = $type.'-'.$from->format('Ymd').'-'.$to->format('Ymd');
        AuditLogger::log('report.exported', null, [], ['type' => $type, 'format' => $request->format, 'rows' => $rows->count()]);

        return match ($request->format) {
            'csv' => response()->streamDownload(function () use ($headers, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
                fputcsv($out, $headers);
                foreach ($rows as $row) {
                    fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row)); // cegah CSV injection
                }
                fclose($out);
            }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']),
            'xlsx' => $this->xlsx($name, $headers, $rows),
            'pdf' => Pdf::loadView('reports.pdf', ['title' => self::TYPES[$type], 'headers' => $headers, 'rows' => $rows, 'from' => $from, 'to' => $to, 's' => $settings])
                ->setPaper('a4', 'landscape')->download($name.'.pdf'),
        };
    }

    private function xlsx(string $name, array $headers, Collection $rows)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'crs').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues($headers));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_values($row)));
        }
        $writer->close();

        return response()->download($tmp, $name.'.xlsx')->deleteFileAfterSend();
    }

    /** @return array{0:string,1:array,2:Collection,3:Carbon,4:Carbon} */
    private function build(Request $request): array
    {
        $type = array_key_exists((string) $request->type, self::TYPES) ? $request->type : 'bookings';
        $from = ($request->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = ($request->date('to') ?? now())->endOfDay();
        $visible = Booking::query()->visibleTo($request->user());

        return match ($type) {
            'payments' => [$type, ['Referensi', 'Booking', 'Pelanggan', 'Metode', 'Status', 'Nominal', 'Dibayar'],
                Payment::query()->with('booking.customer')->whereIn('booking_id', (clone $visible)->select('id'))
                    ->whereBetween('created_at', [$from, $to])->orderBy('id')->get()
                    ->map(fn ($p) => [$p->reference, $p->booking->reference, $p->booking->customer->name, $p->method, $p->status, (float) $p->amount, $p->paid_at?->format('Y-m-d H:i')]), $from, $to],
            'refunds' => [$type, ['Referensi', 'Booking', 'Pelanggan', 'Status', 'Diajukan', 'Disetujui', 'Dieksekusi'],
                Refund::query()->with('booking.customer')->whereIn('booking_id', (clone $visible)->select('id'))
                    ->whereBetween('created_at', [$from, $to])->orderBy('id')->get()
                    ->map(fn ($r) => [$r->reference, $r->booking->reference, $r->booking->customer->name, $r->status, (float) $r->amount_requested, (float) $r->amount_approved, $r->executed_at?->format('Y-m-d H:i')]), $from, $to],
            default => [$type, ['Referensi', 'Tanggal', 'Pelanggan', 'Layanan', 'Qty', 'Status', 'Total', 'Dibayar', 'Refund', 'Kanal'],
                (clone $visible)->with(['customer', 'items.service'])->whereBetween('created_at', [$from, $to])
                    ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->orderBy('id')->get()
                    ->map(fn ($b) => [$b->reference, $b->created_at->format('Y-m-d H:i'), $b->customer->name, $b->items->pluck('service.name')->implode(', '),
                        $b->items->sum('quantity'), $b->status->label(), (float) $b->grand_total, (float) $b->paid_total, (float) $b->refunded_total, $b->channel]), $from, $to],
        };
    }
}
