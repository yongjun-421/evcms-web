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
        Schema::create('pending_email_changes', function (Blueprint $table) {
            // 1. Creates the 'admin_id' column for the foreign key relationship.
            // 2. `constrained()` automatically sets it up to reference the 'id' on the 'admins' table.
            // 3. `onDelete('cascade')` ensures data integrity by deleting pending changes if the associated admin is deleted.
            $table->foreignId('admin_id')->constrained('admins')->onDelete('cascade');

            // Stores the new email address the user wants to change to.
            $table->string('new_email');

            // Stores the unique verification token sent to the user. `unique()` ensures no two tokens are the same.
            $table->string('token')->unique();

            // Records when the request was created, which can be used to check for token expiration.
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pending_email_changes');
    }
};
