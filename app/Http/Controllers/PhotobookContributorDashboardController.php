<?php
namespace App\Http\Controllers;
use App\Models\PhotobookContributorDesign;
use Illuminate\Support\Facades\Auth;
class PhotobookContributorDashboardController extends Controller {
    public function index(){
        $id=Auth::guard('photobook_contributor')->id();
        $q=PhotobookContributorDesign::where('contributor_id',$id);
        return view('photobook.contributor.dashboard',[
            'stats'=>['total'=>$q->count(),'draft'=>(clone $q)->where('status','draft')->count(),'review'=>(clone $q)->whereIn('status',['submitted','review'])->count(),'approved'=>(clone $q)->where('status','approved')->count(),'rejected'=>(clone $q)->where('status','rejected')->count()],
            'recentDesigns'=>$q->latest()->limit(10)->get(),
        ]);
    }
}
