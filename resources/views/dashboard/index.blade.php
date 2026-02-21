@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
        <p class="mt-2 text-sm text-gray-600">Manage your Microsoft 365 tenant integrations</p>
    </div>

    <!-- Add New Tenant Button -->
    <div class="mb-6">
        <button 
            onclick="document.getElementById('addTenantModal').classList.remove('hidden')"
            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
        >
            <i class="fas fa-plus mr-2"></i>
            Add New Tenant
        </button>
    </div>

    <!-- Tenants Grid -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($customers as $customer)
        <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200 hover:shadow-md transition-shadow">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900 truncate">
                        {{ $customer->company_name }}
                    </h3>
                    @if($customer->consent_completed)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-check-circle mr-1"></i> Connected
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            <i class="fas fa-exclamation-circle mr-1"></i> Pending
                        </span>
                    @endif
                </div>

                <div class="space-y-2 text-sm text-gray-600">
                    @if($customer->domain)
                    <p><i class="fas fa-globe w-5"></i> {{ $customer->domain }}</p>
                    @endif
                    
                    @if($customer->azure_tenant_id)
                    <p class="font-mono text-xs truncate">
                        <i class="fas fa-id-badge w-5"></i> {{ substr($customer->azure_tenant_id, 0, 20) }}...
                    </p>
                    @endif

                    @if($customer->consent_completed_at)
                    <p><i class="fas fa-calendar w-5"></i> {{ $customer->consent_completed_at->format('M d, Y') }}</p>
                    @endif
                </div>

                <div class="mt-6 flex gap-2">
                    @if($customer->consent_completed)
                        <a 
                            href="{{ route('dashboard.tenant', $customer->id) }}"
                            class="flex-1 inline-flex justify-center items-center px-3 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    @else
                        <a 
                            href="{{ route('dashboard.consent', ['customer_id' => $customer->id]) }}"
                            class="flex-1 inline-flex justify-center items-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        >
                            <i class="fab fa-microsoft mr-1"></i> Connect M365
                        </a>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full">
            <div class="text-center py-12 bg-white rounded-lg border-2 border-dashed border-gray-300">
                <i class="fas fa-inbox text-gray-400 text-5xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No tenants yet</h3>
                <p class="text-sm text-gray-500 mb-4">Get started by adding your first Microsoft 365 tenant</p>
                <button
                    onclick="document.getElementById('addTenantModal').classList.remove('hidden')"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
                >
                    <i class="fas fa-plus mr-2"></i> Add Your First Tenant
                </button>
            </div>
        </div>
        @endforelse
    </div>

    <!-- Stats Section -->
    @if($customers->count() > 0)
    <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <dt class="text-sm font-medium text-gray-500 truncate">Total Tenants</dt>
                <dd class="mt-1 text-3xl font-semibold text-gray-900">{{ $customers->count() }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <dt class="text-sm font-medium text-gray-500 truncate">Connected</dt>
                <dd class="mt-1 text-3xl font-semibold text-green-600">{{ $customers->where('consent_completed', true)->count() }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <dt class="text-sm font-medium text-gray-500 truncate">Pending</dt>
                <dd class="mt-1 text-3xl font-semibold text-yellow-600">{{ $customers->where('consent_completed', false)->count() }}</dd>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Add Tenant Modal -->
<div id="addTenantModal" class="hidden fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="document.getElementById('addTenantModal').classList.add('hidden')"></div>
        
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="sm:flex sm:items-start">
                <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                    <i class="fas fa-plus text-blue-600"></i>
                </div>
                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left flex-1">
                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                        Add New Tenant
                    </h3>
                    <div class="mt-4">
                        <form method="POST" action="{{ route('dashboard.create-customer') }}">
                            @csrf
                            <div class="space-y-4">
                                <div>
                                    <label for="modal_company_name" class="block text-sm font-medium text-gray-700">Company Name</label>
                                    <input 
                                        type="text" 
                                        name="company_name" 
                                        id="modal_company_name" 
                                        required
                                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                        placeholder="Acme Corporation"
                                    >
                                </div>
                                <div>
                                    <label for="modal_domain" class="block text-sm font-medium text-gray-700">Domain (Optional)</label>
                                    <input 
                                        type="text" 
                                        name="domain" 
                                        id="modal_domain"
                                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                        placeholder="acmecorp.com"
                                    >
                                </div>
                            </div>
                            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                                <button 
                                    type="submit" 
                                    class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm"
                                >
                                    Continue to Microsoft Login
                                </button>
                                <button 
                                    type="button"
                                    onclick="document.getElementById('addTenantModal').classList.add('hidden')"
                                    class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:w-auto sm:text-sm"
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
