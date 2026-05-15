<?php
namespace App\Http\Controllers;
use App\Models\PhotobookContributor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class PhotobookContributorAdminController extends Controller {
 public function index(){return view('photobook.admin.contributors.index',['contributors'=>PhotobookContributor::withCount('designs')->latest()->paginate(20)]);} 
 public function store(Request $r){$d=$r->validate(['name'=>'required','email'=>'required|email|unique:photobook_contributors,email','phone'=>'nullable','password'=>'required|min:6']);$d['password']=Hash::make($d['password']);$d['status']='active';PhotobookContributor::create($d);return back();}
 public function update(Request $r,$id){$c=PhotobookContributor::findOrFail($id);$c->update($r->validate(['name'=>'required','phone'=>'nullable','status'=>'required|in:pending,active,inactive,suspended']));return back();}
}
