<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fin_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('type', 20)->default('bank'); // bank | ewallet | tunai
            $t->bigInteger('opening_balance')->default(0);
            $t->timestamps();
        });

        Schema::create('fin_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type', 3);     // in | out
            $t->string('group', 20);   // penjualan | pendapatan | pendanaan | hpp | operasional | lainnya
            $t->timestamps();
        });

        Schema::create('fin_subcategories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('fin_categories')->cascadeOnDelete();
            $t->string('name');
            $t->unsignedBigInteger('price')->nullable(); // harga jual (produk)
            $t->unsignedBigInteger('hpp')->nullable();   // HPP (produk)
            $t->timestamps();
        });

        Schema::create('fin_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 3);
            $t->date('date')->index();
            $t->foreignId('category_id')->constrained('fin_categories');
            $t->foreignId('subcategory_id')->nullable()->constrained('fin_subcategories')->nullOnDelete();
            $t->foreignId('account_id')->constrained('fin_accounts');
            $t->unsignedInteger('qty')->nullable();
            $t->bigInteger('amount');
            $t->bigInteger('fee')->default(0);
            $t->bigInteger('net');
            $t->string('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('fin_transfers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date')->index();
            $t->foreignId('from_account_id')->constrained('fin_accounts');
            $t->foreignId('to_account_id')->constrained('fin_accounts');
            $t->bigInteger('amount');
            $t->bigInteger('fee')->default(0);
            $t->string('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('fin_assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedBigInteger('purchase_price');
            $t->date('purchase_date');
            $t->unsignedBigInteger('salvage_value')->default(0);
            $t->unsignedInteger('life_months');
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_assets');
        Schema::dropIfExists('fin_transfers');
        Schema::dropIfExists('fin_transactions');
        Schema::dropIfExists('fin_subcategories');
        Schema::dropIfExists('fin_categories');
        Schema::dropIfExists('fin_accounts');
    }
};