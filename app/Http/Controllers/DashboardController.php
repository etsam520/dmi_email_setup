<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\OutlookAdToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Show dashboard with tenant connections
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get all customers for this user
        $customers = $user->customers()
            ->with('outlookToken')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get active customer
        $activeCustomer = $user->activeCustomer;

        return view('dashboard.index', compact('customers', 'activeCustomer'));
    }

    /**
     * Show admin consent initiation page
     */
    public function showConsent(Request $request)
    {
        $customerId = $request->query('customer_id');
        
        $customer = Auth::user()->customers()
            ->findOrFail($customerId);

        return view('dashboard.consent', compact('customer'));
    }

    /**
     * Create a new customer/tenant
     */
    public function createCustomer(Request $request)
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
        ]);

        $customer = Auth::user()->customers()->create([
            'company_name' => $validated['company_name'],
            'domain' => $validated['domain'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('dashboard.consent', ['customer_id' => $customer->id])
            ->with('success', 'Company created! Now connect your Microsoft 365 account.');
    }

    /**
     * Show tenant details
     */
    public function showTenant($id)
    {
        $customer = Auth::user()->customers()
            ->with('outlookToken')
            ->findOrFail($id);

        return view('dashboard.tenant-details', compact('customer'));
    }
}
