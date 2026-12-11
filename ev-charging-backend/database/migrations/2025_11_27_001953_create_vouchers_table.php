<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();

            // Link to template (Optional, just for reference)
            $table->foreignId('voucher_template_id')->nullable()->constrained('voucher_templates')->nullOnDelete();

            // Identity
            $table->string('code')->unique(); // e.g., "WELCOME2024"
            $table->string('name'); // Can be different from template name

            // Core Settings (Copied from Template, but editable per campaign)
            $table->string('claim_type');
            $table->integer('points_required')->nullable();
            $table->text('description')->nullable();
            $table->text('terms')->nullable();

            // Discount Settings
            $table->string('discount_type');
            $table->decimal('discount_value', 10, 2);
            $table->decimal('min_spend', 10, 2)->default(0);
            $table->decimal('discount_cap', 10, 2)->nullable();

            // Inventory Management
            // Null 'total_stock' implies unlimited stock.
            $table->integer('total_stock')->nullable();
            $table->integer('stock_left')->nullable();
            $table->integer('usage_limit_per_user')->default(1);

            // Validity Period (Campaign Duration)
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->integer('valid_days_after_claim')->nullable(); // e.g., 7 days

            // Status Management: 'active', 'inactive', 'draft'
            // Note: 'expired' is a computed state based on end_date, not stored here.
            $table->string('status')->default('draft');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
