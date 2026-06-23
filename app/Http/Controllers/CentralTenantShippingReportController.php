<?php

namespace App\Http\Controllers;

use App\Jobs\SyncJntTrackingJob;
use App\Tenancy\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CentralTenantShippingReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $rows = $this->collectRows($filters);
        $summary = $this->summary($rows);
        $tenantOptions = Tenant::query()->orderBy('name')->get(['id', 'name', 'subdomain']);

        return view('tenants.shipping-report.index', compact('rows', 'summary', 'filters', 'tenantOptions'));
    }

    public function pdf(Request $request)
    {
        $filters = $this->filters($request);
        $rows = $this->collectRows($filters);
        $summary = $this->summary($rows);

        return Pdf::loadView('tenants.shipping-report.pdf', compact('rows', 'summary', 'filters'))
            ->setPaper('a4', 'landscape')
            ->download('laporan-pengiriman-tenant-'.now()->format('Ymd-His').'.pdf');
    }

    public function xlsx(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $rows = $this->collectRows($filters);
        $summary = $this->summary($rows);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Pengiriman');
        $sheet->mergeCells('A1:N1')->setCellValue('A1', 'Laporan Pengiriman Tenant / Subdomain');
        $sheet->mergeCells('A2:N2')->setCellValue('A2', 'Periode: '.$this->periodLabel($filters).' | Total Resi: '.$summary['total_shipments'].' | Total Biaya: Rp '.number_format($summary['total_cost'], 0, ',', '.'));
        $headings = ['No', 'Tenant', 'Subdomain', 'Invoice POS', 'AWB/Resi', 'Provider', 'Paket', 'Biaya', 'Berat', 'Status', 'Pengirim', 'Penerima', 'Waktu Kirim', 'Update Tracking'];
        $sheet->fromArray($headings, null, 'A4');
        $rowNumber = 5;
        foreach ($rows as $index => $row) {
            $sheet->fromArray([
                $index + 1, $row['tenant_name'], $row['subdomain'], $row['invoice_number'], $row['awb_no'], strtoupper($row['provider']), $row['package_label'], (float) $row['shipping_cost'], $row['weight_kg'].' kg', $row['status_label'], $row['shipper_name'], $row['receiver_name'], $row['sent_at_label'], $row['last_tracked_at_label'],
            ], null, 'A'.$rowNumber++);
        }
        $lastRow = max(4, $rowNumber - 1);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFont()->setSize(16)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A4:N4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:N4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');
        $sheet->getStyle('A4:N'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
        $sheet->getStyle('A1:N'.$lastRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('H5:H'.$lastRow)->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'N') as $column) { $sheet->getColumnDimension($column)->setAutoSize(true); }
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(fn () => $writer->save('php://output'), 'laporan-pengiriman-tenant-'.now()->format('Ymd-His').'.xlsx');
    }

    public function track(Request $request, int $tenant, int $shipment): RedirectResponse
    {
        $tenantModel = Tenant::findOrFail($tenant);
        SyncJntTrackingJob::dispatchSync($tenantModel->subdomain, $shipment);

        return back()->with('success', 'Tracking pengiriman tenant '.$tenantModel->name.' berhasil disinkronkan.');
    }

    private function filters(Request $request): array
    {
        return [
            'tenant_id' => $request->input('tenant_id'),
            'status' => $request->input('status'),
            'search' => trim((string) $request->input('search', '')),
            'date_from' => $request->input('date_from', now()->subDays(30)->toDateString()),
            'date_to' => $request->input('date_to', now()->toDateString()),
        ];
    }

    private function collectRows(array $filters): \Illuminate\Support\Collection
    {
        $tenants = Tenant::query()->when($filters['tenant_id'], fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get();
        $rows = collect();
        $tenantConnection = Config::get('tenancy.tenant_connection', 'tenant');
        foreach ($tenants as $tenant) {
            try {
                Config::set("database.connections.$tenantConnection.database", $tenant->database_name);
                DB::purge($tenantConnection);
                $query = DB::connection($tenantConnection)->table('shipments')
                    ->leftJoin('transactions', 'transactions.id', '=', 'shipments.transaction_id')
                    ->select('shipments.*', 'transactions.invoice_number')
                    ->when($filters['status'], fn ($q, $status) => $q->where('shipments.status', $status))
                    ->when($filters['search'] !== '', fn ($q) => $q->where(fn ($s) => $s->where('shipments.awb_no', 'like', '%'.$filters['search'].'%')->orWhere('transactions.invoice_number', 'like', '%'.$filters['search'].'%')->orWhere('shipments.receiver_name', 'like', '%'.$filters['search'].'%')))
                    ->when($filters['date_from'], fn ($q, $date) => $q->whereDate('shipments.created_at', '>=', $date))
                    ->when($filters['date_to'], fn ($q, $date) => $q->whereDate('shipments.created_at', '<=', $date))
                    ->latest('shipments.created_at');
                foreach ($query->get() as $shipment) {
                    $rows->push($this->mapShipment($tenant, $shipment));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return $rows->sortByDesc('created_at')->values();
    }

    private function mapShipment(Tenant $tenant, object $shipment): array
    {
        $sentAt = $shipment->send_start_time ?: $shipment->billed_at ?: $shipment->created_at;
        return [
            'tenant_id' => $tenant->id, 'shipment_id' => $shipment->id, 'tenant_name' => $tenant->name, 'subdomain' => $tenant->subdomain, 'tenant_url' => 'https://'.$tenant->subdomain.'.'.config('app.domain', 'contoh.com'),
            'invoice_number' => $shipment->invoice_number ?: '-', 'awb_no' => $shipment->awb_no ?: '-', 'provider' => $shipment->provider ?: 'jnt', 'package_label' => trim(($shipment->service_name ?: 'J&T').' '.($shipment->product_type ? '('.$shipment->product_type.')' : '')),
            'shipping_cost' => (float) $shipment->shipping_cost, 'weight_kg' => (float) $shipment->weight_kg, 'status' => $shipment->status, 'status_label' => ucwords(str_replace('_', ' ', (string) $shipment->status)),
            'shipper_name' => $shipment->shipper_name ?: '-', 'receiver_name' => $shipment->receiver_name ?: '-', 'sent_at_label' => Carbon::parse($sentAt)->format('d M Y H:i'), 'last_tracked_at_label' => $shipment->last_tracked_at ? Carbon::parse($shipment->last_tracked_at)->format('d M Y H:i') : '-', 'created_at' => $shipment->created_at,
        ];
    }

    private function summary($rows): array
    {
        return ['total_shipments' => $rows->count(), 'total_cost' => $rows->sum('shipping_cost'), 'tenant_count' => $rows->pluck('tenant_id')->unique()->count(), 'delivered_count' => $rows->where('status', 'delivered')->count()];
    }

    private function periodLabel(array $filters): string
    {
        return Carbon::parse($filters['date_from'])->format('d M Y').' - '.Carbon::parse($filters['date_to'])->format('d M Y');
    }
}
