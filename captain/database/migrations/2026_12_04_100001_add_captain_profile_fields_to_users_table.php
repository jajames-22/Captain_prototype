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
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('id');
            $table->string('middle_name')->nullable()->after('first_name');
            $table->string('last_name')->nullable()->after('middle_name');
            $table->string('academic_status')->default('Undergraduate')->after('email');
            $table->json('schools')->nullable()->after('academic_status');
            $table->string('major_field')->nullable()->after('schools');
            $table->text('bio')->nullable()->after('major_field');
            $table->json('credentials')->nullable()->after('bio');
            $table->string('avatar_url')->nullable()->after('credentials');
            $table->json('notification_preferences')->nullable()->after('avatar_url');
            $table->string('active_context')->default('researcher')->after('notification_preferences');
            $table->unsignedBigInteger('active_group_id')->nullable()->after('active_context');
            $table->boolean('is_system_admin')->default(false)->after('active_group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'middle_name',
                'last_name',
                'academic_status',
                'schools',
                'major_field',
                'bio',
                'credentials',
                'avatar_url',
                'notification_preferences',
                'active_context',
                'active_group_id',
                'is_system_admin',
            ]);
        });
    }
};
