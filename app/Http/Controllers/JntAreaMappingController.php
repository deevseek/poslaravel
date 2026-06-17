<?php

namespace App\Http\Controllers;

use App\Models\JntAreaMapping;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JntAreaMappingController extends Controller
{
    public function index(Request $request): View
    {
        $mappings = JntAreaMapping::query()->when($request->filled('search'), fn($q)=>$q->where(fn($s)=>$s->where('city','like','%'.$request->search.'%')->orWhere('district','like','%'.$request->search.'%')->orWhere('dest_area_code','like','%'.$request->search.'%')))->latest()->paginate(20)->withQueryString();
        return view('jnt-area-mappings.index', compact('mappings'));
    }
    public function store(Request $request): RedirectResponse { JntAreaMapping::create($this->validated($request)); return back()->with('success','Mapping disimpan.'); }
    public function update(Request $request, JntAreaMapping $jntAreaMapping): RedirectResponse { $jntAreaMapping->update($this->validated($request)); return back()->with('success','Mapping diperbarui.'); }
    public function destroy(JntAreaMapping $jntAreaMapping): RedirectResponse { $jntAreaMapping->delete(); return back()->with('success','Mapping dihapus.'); }
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['csv'=>'required|file|mimes:csv,txt']); $fh=fopen($request->file('csv')->getRealPath(),'r'); $headers=array_map('trim', fgetcsv($fh) ?: []); $count=0;
        while (($row=fgetcsv($fh)) !== false) { $data=array_combine($headers, array_pad($row,count($headers),null)); if (blank($data['city']??null)||blank($data['district']??null)||blank($data['dest_area_code']??null)) continue; JntAreaMapping::updateOrCreate(['dest_area_code'=>$data['dest_area_code']], array_intersect_key($data, array_flip(['province','city','district','postal_code','origin_code','destination_code','receiver_area','send_site_code','dest_area_code'])) + ['is_active'=>true]); $count++; }
        fclose($fh); return back()->with('success',"{$count} mapping diimpor.");
    }
    private function validated(Request $r): array { return $r->validate(['province'=>'nullable|string|max:255','city'=>'nullable|string|max:255','district'=>'nullable|string|max:255','postal_code'=>'nullable|string|max:20','origin_code'=>'nullable|string|max:255','destination_code'=>'nullable|string|max:255','receiver_area'=>'nullable|string|max:255','send_site_code'=>'nullable|string|max:255','dest_area_code'=>'nullable|string|max:255','is_active'=>'nullable|boolean']); }
}
