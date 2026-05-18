<?php
namespace App\Http\Controllers;
use App\Jobs\PhotoBook\BuildPhotobookDesignSchemaJob;
use App\Models\PhotobookContributorDesign;
use Illuminate\Http\Request;
class PhotobookContributorAdminDesignController extends Controller {
 public function index(Request $r){$q=PhotobookContributorDesign::with('contributor');if($r->filled('status'))$q->where('status',$r->status);if($r->filled('contributor_id'))$q->where('contributor_id',$r->contributor_id);if($r->filled('search'))$q->where('title','like','%'.$r->search.'%');return view('photobook.admin.contributor-designs.index',['designs'=>$q->latest()->paginate(20)]);} 
 public function approve($id){$d=PhotobookContributorDesign::findOrFail($id);$d->update(['status'=>'approved','is_active'=>true,'approved_at'=>now(),'approved_by'=>auth()->id(),'rejection_reason'=>null,'schema_status'=>'processing','schema_error'=>null]);if(config('photobook.build_sync',false)){BuildPhotobookDesignSchemaJob::dispatchSync($d->id,true);}else{BuildPhotobookDesignSchemaJob::dispatch($d->id,true);}return back()->with('success','Desain disetujui. Template sedang diproses di background.');}
 public function reject(Request $r,$id){$d=PhotobookContributorDesign::findOrFail($id);$data=$r->validate(['rejection_reason'=>'required|string']);$d->update(['status'=>'rejected','is_active'=>false,'rejection_reason'=>$data['rejection_reason']]);return back();}
 public function toggle($id){$d=PhotobookContributorDesign::findOrFail($id);$d->update(['is_active'=>!$d->is_active]);return back();}
}
