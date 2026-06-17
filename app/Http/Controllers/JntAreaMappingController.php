<?php

namespace App\Http\Controllers;

use App\Models\JntAreaMapping;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JntAreaMappingController extends Controller
{
    public function index(Request $request): View
    {
        $mappings = JntAreaMapping::query()
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($searchQuery) => $searchQuery
                ->where('province', 'like', '%'.$request->search.'%')
                ->orWhere('city', 'like', '%'.$request->search.'%')
                ->orWhere('district', 'like', '%'.$request->search.'%')
                ->orWhere('postal_code', 'like', '%'.$request->search.'%')
                ->orWhere('destination_code', 'like', '%'.$request->search.'%')
                ->orWhere('receiver_area', 'like', '%'.$request->search.'%')
                ->orWhere('send_site_code', 'like', '%'.$request->search.'%')
                ->orWhere('dest_area_code', 'like', '%'.$request->search.'%')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('jnt-area-mappings.index', compact('mappings'));
    }

    public function store(Request $request): RedirectResponse
    {
        JntAreaMapping::create($this->validated($request));

        return back()->with('success', 'Mapping disimpan.');
    }

    public function update(Request $request, JntAreaMapping $jntAreaMapping): RedirectResponse
    {
        $jntAreaMapping->update($this->validated($request));

        return back()->with('success', 'Mapping diperbarui.');
    }

    public function destroy(JntAreaMapping $jntAreaMapping): RedirectResponse
    {
        $jntAreaMapping->delete();

        return back()->with('success', 'Mapping dihapus.');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['csv' => 'required|file|mimes:csv,txt']);

        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $rawHeaders = fgetcsv($handle) ?: [];
        $headers = array_map(fn ($header) => $this->normalizeHeader((string) $header), $rawHeaders);
        $count = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $rawData = array_combine($headers, array_pad($row, count($headers), null));
            $data = $this->normalizeImportRow(is_array($rawData) ? $rawData : []);

            if (blank($data['city']) || blank($data['district']) || blank($data['dest_area_code'])) {
                $skipped++;
                continue;
            }

            JntAreaMapping::updateOrCreate(
                ['dest_area_code' => $data['dest_area_code']],
                $data + ['is_active' => true]
            );
            $count++;
        }

        fclose($handle);

        $message = "{$count} mapping diimpor.";
        if ($skipped > 0) {
            $message .= " {$skipped} baris dilewati karena kota, kecamatan, atau destAreaCode kosong.";
        }

        return back()->with('success', $message);
    }

    private function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->replaceMatches('/([a-z])([A-Z])/', '$1_$2')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->toString();
    }

    private function normalizeImportRow(array $row): array
    {
        $value = fn (array $keys): ?string => $this->firstFilled($row, $keys);

        return [
            'province' => $value(['province', 'provinsi']),
            'city' => $value(['city', 'kota', 'kabupaten', 'destination_city', 'dest_city', 'receiver_city']),
            'district' => $value(['district', 'kecamatan', 'subdistrict', 'area', 'receiver_district', 'receiver_area_name']),
            'postal_code' => $value(['postal_code', 'postcode', 'zip', 'zipcode', 'receiver_zip', 'kode_pos']),
            'origin_code' => $value(['origin_code', 'origin', 'origin_city_code']),
            'destination_code' => $value(['destination_code', 'destination', 'dest_code', 'dest_city_code', 'receiver_city_code']),
            'receiver_area' => $value(['receiver_area', 'receiver_area_code', 'district_code', 'area_code']),
            'send_site_code' => $value(['send_site_code', 'send_site', 'send_sitecode', 'send_site_id']),
            'dest_area_code' => $value(['dest_area_code', 'dest_area', 'dest_areacode', 'destination_area_code']),
        ];
    }

    private function firstFilled(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'province' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'origin_code' => 'nullable|string|max:255',
            'destination_code' => 'nullable|string|max:255',
            'receiver_area' => 'nullable|string|max:255',
            'send_site_code' => 'nullable|string|max:255',
            'dest_area_code' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);
    }
}
