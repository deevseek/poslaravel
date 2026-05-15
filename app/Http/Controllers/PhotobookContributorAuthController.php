<?php
namespace App\Http\Controllers;

use App\Models\PhotobookContributor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PhotobookContributorAuthController extends Controller {
    public function showLogin(){ return view('photobook.contributor.auth.login'); }
    public function login(Request $r){
        $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
        $contributor=PhotobookContributor::where('email',$data['email'])->first();
        if($contributor && $contributor->status==='pending'){return back()->withErrors(['email'=>'Akun Anda masih menunggu persetujuan admin.']);}
        if($contributor && in_array($contributor->status,['inactive','suspended'])){return back()->withErrors(['email'=>'Akun Anda tidak aktif.']);}
        if(Auth::guard('photobook_contributor')->attempt($data)){
            $r->session()->regenerate();
            Auth::guard('photobook_contributor')->user()->update(['last_login_at'=>now()]);
            return redirect()->route('desainer.dashboard');
        }
        return back()->withErrors(['email'=>'Email atau password salah.']);
    }
    public function logout(Request $r){Auth::guard('photobook_contributor')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('desainer.login');}
}
