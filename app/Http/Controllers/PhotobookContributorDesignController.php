<?php
namespace App\Http\Controllers;
use App\Models\PhotobookContributor;
use App\Models\PhotobookContributorDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Support\DesignerPortalContext;
class PhotobookContributorDesignController extends Controller {
    public function index(Request $r){$user=Auth::guard('photobook_contributor')->user();$isAdmin = DesignerPortalContext::isCentralSuperUser() || ($user?->canManageAllDesigns() ?? false);$q=PhotobookContributorDesign::with('contributor');if(!$isAdmin){$q->where('contributor_id',$user->id);}elseif($r->filled('contributor_id')){$q->where('contributor_id',$r->contributor_id);}if($r->filled('search'))$q->where('title','like','%'.$r->search.'%');if($r->filled('status'))$q->where('status',$r->status);if($r->filled('category'))$q->where('category',$r->category);return view('photobook.contributor.designs.index',['designs'=>$q->latest()->paginate(15),'isAdmin'=>$isAdmin,'contributors'=>PhotobookContributor::orderBy('name')->get()]);}
    public function create(){return view('photobook.contributor.designs.form',['design'=>new PhotobookContributorDesign()]);}
    public function store(Request $r){$d=$this->valid($r);$d['contributor_id']=Auth::guard('photobook_contributor')->id();$d['status']=$r->boolean('submit_review')?'submitted':'draft';$design=PhotobookContributorDesign::create($d);$this->upload($r,$design);$design->refresh();if($r->boolean('submit_review') && (empty($design->thumbnail) || empty($design->idml_file))){return back()->withErrors(['thumbnail'=>'Thumbnail dan file IDML wajib diunggah untuk submit review.'])->withInput();}return redirect()->route('desainer.designs.index');}
    public function edit($id){$design=$this->mine($id);return view('photobook.contributor.designs.form',compact('design'));}
    public function update(Request $r,$id){$design=$this->mine($id);$d=$this->valid($r,$id);if($r->boolean('submit_review'))$d['status']='submitted';$design->update($d);$this->upload($r,$design);$design->refresh();if($r->boolean('submit_review') && (empty($design->thumbnail) || empty($design->idml_file))){return back()->withErrors(['thumbnail'=>'Thumbnail dan file IDML wajib diunggah untuk submit review.'])->withInput();}return back()->with('success','Desain diperbarui.');}
    public function destroy($id){$design=$this->mine($id);if(method_exists($design,'orders') && $design->orders()->exists()){$design->update(['is_active'=>false,'status'=>'inactive']);return back()->withErrors('Desain sudah dipakai order. Desain dinonaktifkan dan tidak dapat dihapus permanen.');}$design->delete();return back()->with('success','Desain dihapus.');}
    private function mine($id){$user=Auth::guard('photobook_contributor')->user();$isAdmin = DesignerPortalContext::isCentralSuperUser() || ($user?->canManageAllDesigns() ?? false);$q=PhotobookContributorDesign::query();if(!$isAdmin){$q->where('contributor_id',$user->id);}return $q->findOrFail($id);}    
    private function valid(Request $r,$id=null){$isSubmitReview=$r->boolean('submit_review');$requiredIfSubmit=$isSubmitReview?'required':'nullable';return $r->validate(['title'=>$isSubmitReview?'required|string|max:255':'required|string|max:255','category'=>$requiredIfSubmit.'|string|max:255','theme'=>$requiredIfSubmit.'|string|max:255','size'=>$requiredIfSubmit.'|string|max:255','total_pages'=>$requiredIfSubmit.'|integer|min:1','page_size'=>'nullable|string|max:255','cover_type'=>'nullable|string|max:255','paper_type'=>'nullable|string|max:255','description'=>'nullable|string','price'=>'nullable|numeric|min:0','commission_type'=>'nullable|in:fixed,percentage','commission_value'=>'nullable|numeric|min:0','thumbnail'=>'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096','idml_file'=>'nullable|file|max:51200|extensions:idml','preview_file'=>'nullable|file|mimes:pdf,jpg,jpeg,png,zip|max:20480','source_file'=>'nullable|file|mimes:psd,ai,cdr,pdf,zip|max:51200']);}
    private function upload(Request $r,PhotobookContributorDesign $design):void
    {
        $baseDir="photobook/contributors/{$design->contributor_id}/designs/{$design->id}";
        $directories=['thumbnail'=>'thumbnail','idml_file'=>'idml','preview_file'=>'preview','source_file'=>'source'];

        foreach($directories as $field=>$folder){
            if(!$r->hasFile($field)){
                continue;
            }

            $oldPath=$this->normalizePublicPath($design->{$field});
            $extension=strtolower($r->file($field)->getClientOriginalExtension());
            $safeName=$field.'-'.now()->format('YmdHis').'-'.Str::random(12).'.'.$extension;
            $newPath=$r->file($field)->storeAs($baseDir.'/'.$folder,$safeName,'public');
            $design->{$field}=$newPath;

            if(!empty($oldPath) && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)){
                Storage::disk('public')->delete($oldPath);
            }
        }

        $design->save();
    }

    private function normalizePublicPath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $normalized = trim($path);
        $normalized = preg_replace('#^https?://[^/]+/#', '', $normalized);
        $normalized = preg_replace('#^/?public/storage/#', '', $normalized);
        $normalized = preg_replace('#^/?storage/app/public/#', '', $normalized);
        $normalized = preg_replace('#^/?storage/#', '', $normalized);

        return ltrim((string) $normalized, '/');
    }
}
