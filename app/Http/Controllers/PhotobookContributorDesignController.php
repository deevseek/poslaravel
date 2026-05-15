<?php
namespace App\Http\Controllers;
use App\Models\PhotobookContributorDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class PhotobookContributorDesignController extends Controller {
    public function index(Request $r){$q=PhotobookContributorDesign::where('contributor_id',Auth::guard('photobook_contributor')->id());if($r->filled('search'))$q->where('title','like','%'.$r->search.'%');if($r->filled('status'))$q->where('status',$r->status);return view('photobook.contributor.designs.index',['designs'=>$q->latest()->paginate(15)]);} 
    public function create(){return view('photobook.contributor.designs.form',['design'=>new PhotobookContributorDesign()]);}
    public function store(Request $r){$d=$this->valid($r);$d['contributor_id']=Auth::guard('photobook_contributor')->id();$d['status']=$r->boolean('submit_review')?'submitted':'draft';$design=PhotobookContributorDesign::create($d);$this->upload($r,$design);return redirect()->route('desainer.designs.index');}
    public function edit($id){$design=$this->mine($id);abort_unless(in_array($design->status,['draft','rejected','submitted']),403);return view('photobook.contributor.designs.form',compact('design'));}
    public function update(Request $r,$id){$design=$this->mine($id);$d=$this->valid($r,$id);if($r->boolean('submit_review'))$d['status']='submitted';$design->update($d);$this->upload($r,$design);return back()->with('success','Desain diperbarui.');}
    public function destroy($id){$this->mine($id)->delete();return back()->with('success','Desain dihapus.');}
    private function mine($id){return PhotobookContributorDesign::where('contributor_id',Auth::guard('photobook_contributor')->id())->findOrFail($id);}    
    private function valid(Request $r,$id=null){return $r->validate(['title'=>'required','category'=>'required','theme'=>'required','size'=>'required','total_pages'=>'required|integer|min:1','cover_type'=>'nullable','paper_type'=>'nullable','description'=>'nullable','price'=>'nullable|numeric|min:0','commission_type'=>'nullable|in:fixed,percentage','commission_value'=>'nullable|numeric|min:0','thumbnail'=>$id?'nullable|file|mimes:jpg,jpeg,png,webp|max:4096':'required|file|mimes:jpg,jpeg,png,webp|max:4096','preview_file'=>'nullable|file|mimes:pdf,jpg,jpeg,png,zip|max:20480','source_file'=>'nullable|file|mimes:psd,ai,cdr,pdf,zip|max:51200']);}
    private function upload(Request $r,PhotobookContributorDesign $design):void{$dir="public/photobook/contributors/{$design->contributor_id}/designs/{$design->id}";foreach(['thumbnail','preview_file','source_file'] as $f){if($r->hasFile($f)){$design->{$f}=$r->file($f)->store($dir);}}$design->save();}
}
