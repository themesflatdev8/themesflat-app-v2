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
        Schema::create('shops', function (Blueprint $table) {
            $table->bigInteger('id');
            $table->string("name")->nullable();
            $table->string('shopify_domain');
            $table->string('domain')->nullable();
            $table->string('shopify_plan')->nullable();
            $table->string('shopify_theme')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('app_status')->default(0);
            $table->string('app_version', 100)->nullable();
            $table->string('billing_on')->nullable();
            $table->string('cancelled_on')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->string('access_token')->nullable();
            $table->timestamps();
            $table->primary('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shops');
    }
};
