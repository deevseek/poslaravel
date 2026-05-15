<?php
namespace App\Http\Controllers;
use App\Models\PhotobookContributorEarning;
use Illuminate\Http\Request;
class PhotobookContributorAdminEarningController extends Controller {
 public function index(Request $r){$q=PhotobookContributorEarning::with(['contributor','design']);if($r->filled('status'))$q->where('status',$r->status);if($r->filled('contributor_id'))$q->where('contributor_id',$r->contributor_id);return view('photobook.admin.contributor-earnings.index',['earnings'=>$q->latest()->paginate(20)]);} 
 public function markPaid($id){PhotobookContributorEarning::findOrFail($id)->update(['status'=>'paid','paid_at'=>now()]);return back();}
}
