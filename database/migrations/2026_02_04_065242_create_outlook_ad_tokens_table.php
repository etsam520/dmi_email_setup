<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('outlook_ad_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->unique(); // Customer's Azure AD Tenant ID
            $table->string('tenant_name')->nullable(); // Customer company name
            $table->text('access_token');// Can be long
            $table->text('refresh_token')->nullable(); // Can be long
            $table->timestamp('expires_at'); // Token expiry timestamp
            $table->string('token_type')->default('Bearer');
            $table->text('scope')->nullable();
            $table->string('admin_email')->nullable(); // Who gave consent
            $table->timestamp('consent_granted_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes for better performance
            $table->index(['tenant_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlook_ad_tokens');
    }
};
