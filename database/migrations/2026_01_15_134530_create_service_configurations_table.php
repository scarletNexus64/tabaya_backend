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
        Schema::create('service_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('service_type')->unique(); // whatsapp, nexah_sms, freemopay, notification_preferences
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable(); // For additional config storage

            // WhatsApp Configuration
            $table->text('whatsapp_api_token')->nullable();
            $table->string('whatsapp_phone_number_id')->nullable();
            $table->string('whatsapp_api_version')->default('v17.0');
            $table->string('whatsapp_template_name')->nullable();
            $table->string('whatsapp_language')->default('fr');

            // Nexah SMS Configuration
            $table->string('nexah_base_url')->nullable();
            $table->string('nexah_send_endpoint')->default('/send');
            $table->string('nexah_credits_endpoint')->default('/credits');
            $table->string('nexah_user')->nullable();
            $table->string('nexah_password')->nullable();
            $table->string('nexah_sender_id')->nullable();

            // FreeMoPay Configuration
            $table->string('freemopay_base_url')->nullable();
            $table->string('freemopay_app_key')->nullable();
            $table->text('freemopay_secret_key')->nullable();
            $table->string('freemopay_callback_url')->nullable();
            $table->integer('freemopay_init_payment_timeout')->default(60);
            $table->integer('freemopay_status_check_timeout')->default(30);
            $table->integer('freemopay_token_timeout')->default(30);
            $table->integer('freemopay_token_cache_duration')->default(3600); // 1 hour in seconds
            $table->integer('freemopay_max_retries')->default(3);
            $table->decimal('freemopay_retry_delay', 3, 1)->default(2.0);

            // PayPal Configuration
            $table->string('paypal_mode')->default('sandbox'); // sandbox or live
            $table->string('paypal_client_id')->nullable();
            $table->text('paypal_client_secret')->nullable();
            $table->string('paypal_webhook_id')->nullable();

            // Preferences
            $table->string('default_notification_channel')->default('sms'); // sms, whatsapp, email

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_configurations');
    }
};
