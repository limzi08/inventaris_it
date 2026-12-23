<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('karyawan');
            $t->foreignId('department_id')->nullable()->constrained();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 5)->unique();
            $t->unsignedInteger('maintenance_interval_days')->nullable();
            $t->timestamps();
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('asset_code')->unique();
            $t->string('name');
            $t->foreignId('category_id')->constrained();
            $t->string('brand')->nullable();
            $t->string('model')->nullable();
            $t->string('serial_number')->nullable();
            $t->json('specs')->nullable();
            $t->foreignId('location_id')->constrained();
            $t->string('status')->default('tersedia');
            $t->date('purchase_date')->nullable();
            $t->date('warranty_until')->nullable();
            $t->date('next_maintenance_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('asset_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->dateTime('assigned_at');
            $t->dateTime('returned_at')->nullable();
            $t->string('condition_out')->nullable();
            $t->string('condition_in')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('service_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            $t->foreignId('technician_id')->constrained('users');
            $t->string('type');
            $t->text('problem')->nullable();
            $t->text('action')->nullable();
            $t->decimal('cost', 12, 2)->default(0);
            $t->string('vendor')->nullable();
            $t->dateTime('started_at');
            $t->dateTime('finished_at')->nullable();
            $t->string('result')->nullable();
            $t->timestamps();
        });

        Schema::create('damage_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            $t->foreignId('reporter_id')->constrained('users');
            $t->text('description');
            $t->string('status')->default('baru');
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('asset_id')->constrained();
            $t->string('event');
            $t->json('changes')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'damage_reports', 'service_records', 'asset_assignments', 'assets', 'locations', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('department_id');
            $t->dropColumn('role');
        });
        Schema::dropIfExists('departments');
    }
};