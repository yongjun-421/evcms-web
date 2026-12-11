<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('action', 20);
            $table->string('entity_type', 100)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('http_method', 10)->nullable();
            $table->string('endpoint_path', 255)->nullable();
            $table->integer('status_code')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            // Indexes for performance
            $table->index('admin_id', 'idx_admin_id');
            $table->index(['entity_type', 'entity_id'], 'idx_entity');
            $table->index('action', 'idx_action');
            $table->index('created_at', 'idx_created_at');
            $table->index('status_code', 'idx_status_code');
            
            // Foreign key constraint
            $table->foreign('admin_id', 'fk_admin_audit_logs_admin_id')
                  ->references('id')
                  ->on('admins')
                  ->onDelete('set null');
        });
        
        // Add trigger functions and triggers to prevent updates and deletes on audit logs (immutability)
        // This ensures audit log integrity as per Requirements 3.1, 3.3
        
        // Create function to prevent updates
        DB::unprepared('
            CREATE OR REPLACE FUNCTION prevent_audit_log_update()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION \'Audit logs cannot be modified\';
            END;
            $$ LANGUAGE plpgsql;
        ');
        
        // Create function to prevent deletes
        DB::unprepared('
            CREATE OR REPLACE FUNCTION prevent_audit_log_delete()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION \'Audit logs cannot be deleted\';
            END;
            $$ LANGUAGE plpgsql;
        ');
        
        // Create trigger for updates
        DB::unprepared('
            CREATE TRIGGER prevent_admin_audit_logs_update
            BEFORE UPDATE ON admin_audit_logs
            FOR EACH ROW
            EXECUTE FUNCTION prevent_audit_log_update();
        ');
        
        // Create trigger for deletes
        DB::unprepared('
            CREATE TRIGGER prevent_admin_audit_logs_delete
            BEFORE DELETE ON admin_audit_logs
            FOR EACH ROW
            EXECUTE FUNCTION prevent_audit_log_delete();
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop triggers first
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_admin_audit_logs_update ON admin_audit_logs');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_admin_audit_logs_delete ON admin_audit_logs');
        
        // Drop functions
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_audit_log_update()');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_audit_log_delete()');
        
        Schema::dropIfExists('admin_audit_logs');
    }
};
