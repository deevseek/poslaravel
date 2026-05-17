<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PhotobookAuthController extends Controller
{
    public function google(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'name' => 'required|string|max:255',
            'google_id' => 'required|string|max:255',
            'avatar' => 'nullable|url',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
        ]);

        $customer = Customer::firstOrNew(['email' => $data['email']]);
        $customer->fill($data);
        $customer->save();

        $plain = Str::random(60);
        $customer->update(['api_token' => hash('sha256', $plain)]);

        return response()->json(['success'=>true,'message'=>'Login Google berhasil','data'=>['token'=>$plain,'customer'=>['id'=>$customer->id,'name'=>$customer->name,'email'=>$customer->email,'avatar'=>$customer->avatar,'phone'=>$customer->phone,'address'=>$customer->address]]]);
    }

    public function me(Request $request)
    {
        $customer=$request->attributes->get('photobook_customer');
        return response()->json(['success'=>true,'message'=>'Data customer login','data'=>['id'=>$customer->id,'name'=>$customer->name,'email'=>$customer->email,'avatar'=>$customer->avatar,'phone'=>$customer->phone,'address'=>$customer->address]]);
    }

    public function logout(Request $request)
    {
        $customer = $request->attributes->get('photobook_customer');
        $customer->update(['api_token' => null]);
        return response()->json(['success'=>true,'message' => 'Logout berhasil','data'=>null]);
    }
}
