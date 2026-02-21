@extends('layouts.app')

@section('title', 'Connect Microsoft 365')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-8 text-white">
            <div class="flex items-center justify-center mb-4">
                <i class="fab fa-microsoft text-6xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-center">Connect Microsoft 365</h1>
            <p class="mt-2 text-center text-blue-100">
                Integrate {{ $customer->company_name }} with Microsoft Graph
            </p>
        </div>

        <!-- Content -->
        <div class="px-6 py-8">
            <!-- Company Info -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="text-sm font-medium text-gray-700 mb-2">Company Details</h3>
                <dl class="space-y-1">
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Company:</dt>
                        <dd class="text-gray-900 font-medium">{{ $customer->company_name }}</dd>
                    </div>
                    @if($customer->domain)
                    <div class="flex justify-between text-sm">
                        <dt class="text-gray-600">Domain:</dt>
                        <dd class="text-gray-900 font-medium">{{ $customer->domain }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            <!-- Instructions -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">What happens next?</h2>
                <ol class="space-y-4">
                    <li class="flex items-start">
                        <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 text-blue-600 font-semibold text-sm mr-3">1</span>
                        <div>
                            <h3 class="font-medium text-gray-900">Microsoft Login</h3>
                            <p class="text-sm text-gray-600">You'll be redirected to Microsoft's secure login page</p>
                        </div>
                    </li>
                    <li class="flex items-start">
                        <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 text-blue-600 font-semibold text-sm mr-3">2</span>
                        <div>
                            <h3 class="font-medium text-gray-900">Admin Consent</h3>
                            <p class="text-sm text-gray-600">Sign in with your Microsoft 365 admin account</p>
                        </div>
                    </li>
                    <li class="flex items-start">
                        <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 text-blue-600 font-semibold text-sm mr-3">3</span>
                        <div>
                            <h3 class="font-medium text-gray-900">Grant Permissions</h3>
                            <p class="text-sm text-gray-600">Accept the requested permissions for our app</p>
                        </div>
                    </li>
                    <li class="flex items-start">
                        <span class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 text-blue-600 font-semibold text-sm mr-3">4</span>
                        <div>
                            <h3 class="font-medium text-gray-900">Start Sending Emails</h3>
                            <p class="text-sm text-gray-600">Once connected, you can send emails from your M365 tenant</p>
                        </div>
                    </li>
                </ol>
            </div>

            <!-- Permissions -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Required Permissions</h2>
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-0.5 mr-2"></i>
                            <span><strong>Mail.Send</strong> - Send emails as any user in your organization</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-0.5 mr-2"></i>
                            <span><strong>User.Read</strong> - Read basic user profile information</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-0.5 mr-2"></i>
                            <span><strong>offline_access</strong> - Maintain access to granted permissions</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Security Notice -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-8">
                <div class="flex">
                    <i class="fas fa-shield-alt text-yellow-600 mt-0.5 mr-3"></i>
                    <div>
                        <h3 class="text-sm font-medium text-yellow-800 mb-1">Security & Privacy</h3>
                        <p class="text-sm text-yellow-700">
                            Your Microsoft 365 credentials are never stored. We only receive a secure token to send emails on your behalf. You can revoke access at any time from your Microsoft admin portal.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-4">
                <a 
                    href="{{ route('dashboard') }}"
                    class="flex-1 inline-flex justify-center items-center px-6 py-3 border border-gray-300 shadow-sm text-base font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Dashboard
                </a>
                <form action="{{ route('azure.admin-consent') }}" method="GET" class="flex-1">
                    @csrf
                    <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                    <button 
                        type="submit"
                        class="w-full inline-flex justify-center items-center px-6 py-3 border border-transparent shadow-sm text-base font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        <i class="fab fa-microsoft mr-2"></i>
                        Connect with Microsoft
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="mt-8 bg-white shadow rounded-lg p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Frequently Asked Questions</h2>
        <dl class="space-y-4">
            <div>
                <dt class="text-sm font-medium text-gray-900">Do I need to be a Microsoft 365 admin?</dt>
                <dd class="mt-1 text-sm text-gray-600">Yes, you must have admin privileges in your Microsoft 365 tenant to grant consent.</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-900">Is my data secure?</dt>
                <dd class="mt-1 text-sm text-gray-600">Absolutely. We use Microsoft's official OAuth 2.0 authentication. Your credentials are never exposed to our application.</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-900">Can I revoke access later?</dt>
                <dd class="mt-1 text-sm text-gray-600">Yes, you can revoke access anytime from your Microsoft Azure AD admin portal or from our dashboard.</dd>
            </div>
        </dl>
    </div>
</div>
@endsection
