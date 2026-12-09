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
        Schema::table('sms_messages', function (Blueprint $table) {
            $table->string('from')->nullable()->change();
            $table->text('body')->nullable()->change();

            $table->string('account_sid', 34)->nullable()->after('id');
            $table->string('messaging_service_sid', 34)->nullable()->after('from');
            $table->string('api_version', 16)->default('2010-04-01')->after('account_sid');
            $table->string('direction', 32)->default('outbound-api')->after('status');
            $table->string('num_segments', 8)->default('1')->after('direction');
            $table->string('num_media', 8)->default('0')->after('num_segments');
            $table->string('price', 32)->nullable()->after('num_media');
            $table->string('price_unit', 8)->nullable()->after('price');
            $table->integer('error_code')->nullable()->after('price_unit');
            $table->text('error_message')->nullable()->after('error_code');
            $table->string('status_callback')->nullable()->after('error_message');
            $table->string('content_sid', 34)->nullable()->after('status_callback');
            $table->json('media_urls')->nullable()->after('content_sid');
            $table->timestamp('date_sent')->nullable()->after('media_urls');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sms_messages', function (Blueprint $table) {
            $table->dropColumn([
                'account_sid',
                'messaging_service_sid',
                'api_version',
                'direction',
                'num_segments',
                'num_media',
                'price',
                'price_unit',
                'error_code',
                'error_message',
                'status_callback',
                'content_sid',
                'media_urls',
                'date_sent',
            ]);

            $table->string('from')->nullable(false)->change();
            $table->text('body')->nullable(false)->change();
        });
    }
};
