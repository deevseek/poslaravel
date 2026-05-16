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

        return response()->json(['token' => $plain, 'customer' => $customer]);
    }

    public function me(Request $request)
    {
        return response()->json($request->attributes->get('photobook_customer'));
    }

    public function logout(Request $request)
    {
        $customer = $request->attributes->get('photobook_customer');
        $customer->update(['api_token' => null]);
        return response()->json(['message' => 'Logout berhasil']);
    }
}
