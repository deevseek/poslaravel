<?php
namespace App\Http\Controllers;
use App\Models\PhotobookContributor;
use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookContributorEarning;
use Illuminate\Support\Facades\Auth;
use App\Support\DesignerPortalContext;
class PhotobookContributorDashboardController extends Controller {
    public function index(){
        $user=Auth::guard('photobook_contributor')->user();
        if(DesignerPortalContext::isCentralSuperUser() || $user?->isAdminDesainer()){
            $dq=PhotobookContributorDesign::query(); $eq=PhotobookContributorEarning::query();
            return view('photobook.contributor.dashboard',['stats'=>[
                'total_contributor'=>PhotobookContributor::count(),'active_contributor'=>PhotobookContributor::where('status','active')->count(),
                'total'=>$dq->count(),'review'=>(clone $dq)->whereIn('status',['submitted','review'])->count(),'approved'=>(clone $dq)->where('status','approved')->count(),'rejected'=>(clone $dq)->where('status','rejected')->count(),
                'commission_pending'=>(clone $eq)->where('status','pending')->sum('amount'),'commission_paid'=>(clone $eq)->where('status','paid')->sum('amount'),
            ],'recentDesigns'=>PhotobookContributorDesign::with('contributor')->latest()->limit(10)->get(),'waitingDesigns'=>PhotobookContributorDesign::with('contributor')->whereIn('status',['submitted','review'])->latest()->limit(10)->get(),'categories'=>PhotobookContributorDesign::select('category')->distinct()->pluck('category')]);
        }
        if (!$user) { return redirect()->route('desainer.login'); }
        $id=$user->id; $q=PhotobookContributorDesign::where('contributor_id',$id); $earnings=PhotobookContributorEarning::where('contributor_id',$id);
        return view('photobook.contributor.dashboard',['stats'=>['total'=>$q->count(),'draft'=>(clone $q)->where('status','draft')->count(),'review'=>(clone $q)->whereIn('status',['submitted','review'])->count(),'approved'=>(clone $q)->where('status','approved')->count(),'rejected'=>(clone $q)->where('status','rejected')->count(),'commission_total'=>(clone $earnings)->sum('amount'),'commission_pending'=>(clone $earnings)->where('status','pending')->sum('amount'),'commission_paid'=>(clone $earnings)->where('status','paid')->sum('amount'),],'recentDesigns'=>$q->latest()->limit(10)->get()]);
    }
}
