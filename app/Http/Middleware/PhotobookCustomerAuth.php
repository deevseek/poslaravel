<?php
namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;

class PhotobookCustomerAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        abort_unless($token, 401, 'Unauthorized');

        $customer = Customer::where('api_token', hash('sha256', $token))->first();
        abort_unless($customer, 401, 'Unauthorized');

        $request->attributes->set('photobook_customer', $customer);

        return $next($request);
    }
}
