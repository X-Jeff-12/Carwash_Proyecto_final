<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Crea tabla de roles y migra la columna role (string) a role_id (FK).
 * Roles: admin (gestión total), viewer (solo consulta).
 */
return new class extends Migration {
    public function up(): void
    {
        // 1. Crear tabla roles
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->string('descripcion', 100)->nullable();
            $table->timestamps();
        });

        // 2. Insertar roles base
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'descripcion' => 'Acceso total: gestión de datos, usuarios y configuración', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'viewer', 'descripcion' => 'Solo lectura: consulta de reportes y datos', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 3. Agregar role_id a users (default viewer)
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->default(2)->after('password');
        });

        // 4. Migrar datos existentes: admin → 1, todo lo demás → 2 (viewer)
        DB::table('users')->where('role', 'admin')->update(['role_id' => 1]);
        DB::table('users')->where('role', '!=', 'admin')->update(['role_id' => 2]);

        // 5. Agregar FK
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('role_id')->references('id')->on('roles');
        });

        // 6. Eliminar columna role string
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        // Restaurar columna role string
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('viewer')->after('password');
        });

        // Migrar datos de vuelta
        DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->update(['users.role' => DB::raw('roles.name')]);

        // Quitar FK y columna role_id
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });

        Schema::dropIfExists('roles');
    }
};
