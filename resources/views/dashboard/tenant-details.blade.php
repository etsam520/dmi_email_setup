@extends('layouts.app')

@section('title', 'Tenant Details')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-8">
        <a href="{{ route('dashboard') }}" class="text-sm text-blue-600 hover:text-blue-800 mb-2 inline-flex items-center">
            <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
        </a>
        <h1 class="text-3xl font-bold text-gray-900">{{ $customer->company_name }}</h1>
        <p class="mt-2 text-sm text-gray-600">Tenant integration details and status</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Tenant Information -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h2 class="text-lg font-medium text-gray-900">Tenant Information</h2>
            </div>
            <div class="px-6 py-5">
                <dl class="space-y-4">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Company Name</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $customer->company_name }}</dd>
                    </div>
                    @if($customer->domain)
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Domain</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $customer->domain }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Azure Tenant ID</dt>
                        <dd class="mt-1 text-sm text-gray-900 font-mono">{{ $customer->azure_tenant_id ?? 'Not connected' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1">
                            @if($customer->consent_completed)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i> Connected
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Not Connected
                                </span>
                            @endif
                        </dd>
                    </div>
                    @if($customer->consent_completed_at)
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Connected At</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $customer->consent_completed_at->format('F j, Y g:i A') }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        <!-- Token Status -->
        @if($customer->outlookToken)
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h2 class="text-lg font-medium text-gray-900">Token Status</h2>
            </div>
            <div class="px-6 py-5">
                <dl class="space-y-4">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Token Active</dt>
                        <dd class="mt-1">
                            @if($customer->outlookToken->is_active)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check mr-1"></i> Active
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-times mr-1"></i> Inactive
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Expires At</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $customer->outlookToken->expires_at->format('F j, Y g:i A') }}
                            @if($customer->outlookToken->expires_at->isPast())
                                <span class="text-red-600">(Expired)</span>
                            @else
                                <span class="text-green-600">({{ $customer->outlookToken->expires_at->diffForHumans() }})</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Admin Email</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $customer->outlookToken->admin_email ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Permissions</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $customer->outlookToken->scope }}</dd>
                    </div>
                </dl>
            </div>
        </div>
        @else
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200">
                <h2 class="text-lg font-medium text-gray-900">Token Status</h2>
            </div>
            <div class="px-6 py-5">
                <div class="text-center py-8">
                    <i class="fas fa-key text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-600">No token found. Please complete the admin consent flow.</p>
                    <a 
                        href="{{ route('dashboard.consent', ['customer_id' => $customer->id]) }}"
                        class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
                    >
                        <i class="fab fa-microsoft mr-2"></i>
                        Connect Microsoft 365
                    </a>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Actions -->
    <div class="mt-8 bg-white shadow rounded-lg overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Actions</h2>
        </div>
        <div class="px-6 py-5">
            <div class="flex flex-wrap gap-4">
                @if(!$customer->consent_completed)
                <a 
                    href="{{ route('dashboard.consent', ['customer_id' => $customer->id]) }}"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
                >
                    <i class="fab fa-microsoft mr-2"></i>
                    Connect Microsoft 365
                </a>
                @else
                <button 
                    onclick="testEmailSending()"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700"
                >
                    <i class="fas fa-paper-plane mr-2"></i>
                    Send Test Email
                </button>
                <button 
                    onclick="if(confirm('Are you sure you want to revoke access?')) revokeConsent()"
                    class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
                >
                    <i class="fas fa-times-circle mr-2"></i>
                    Revoke Access
                </button>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function testEmailSending() {
    alert('Test email functionality - integrate with your backend endpoint');
    // You can implement this to actually send a test email
}

function revokeConsent() {
    fetch("{{ route('azure.revoke-consent') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
            tenant_id: "{{ $customer->azure_tenant_id }}"
        })
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        window.location.reload();
    })
    .catch(error => {
        alert('Error revoking consent');
        console.error(error);
    });
}
</script>
@endsection
