<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['assets', 'services', 'processes', 'suppliers', 'clients'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->string('name');
                if (in_array($table, ['assets', 'services', 'processes'])) {
                    $t->foreignId('company_id')->constrained();
                    $t->foreignId('owner_id')->nullable()->constrained('users');
                    $t->unique(['company_id', 'name']);
                } else {
                    $t->unique('name');
                }
                if ($table === 'assets') {
                    $t->foreignId('custodian_id')->nullable()->constrained('users');
                    $t->string('kind')->nullable();
                    $t->string('sensitivity')->nullable();
                    $t->string('criticality')->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('contracts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('service');
            $t->string('criticality');
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->text('evaluation');
            $t->bigInteger('document_version_id')->nullable();
            $t->timestamps();
        });
        Schema::create('integrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('service_id')->constrained();
            foreach (['api', 'environment', 'permissions', 'data', 'operations'] as $key) {
                $t->text($key);
            }
            $t->timestamps();
        });
        Schema::create('dependencies', function (Blueprint $t) {
            $t->id();
            $t->string('source');
            $t->string('target');
            $t->text('reason');
            $t->unique(['source', 'target']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['dependencies', 'integrations', 'contracts', 'clients', 'suppliers', 'processes', 'services', 'assets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
