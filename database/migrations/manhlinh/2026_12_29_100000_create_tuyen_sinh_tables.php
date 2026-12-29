<?php

use App\Support\ManhlinhMoto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): string
    {
        return ManhlinhMoto::connection();
    }

    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        $schema->create('NguoiTuyenSinh', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('HoTen', 150)->unique();
        });
        $schema->create('HocVienTuyenSinh', function (Blueprint $table) {
            $table->string('MaDK', 50)->primary();
            $table->string('SDT', 25)->nullable();
            $table->unsignedInteger('NguoiTuyenSinhId')->nullable();
            $table->foreign('NguoiTuyenSinhId')->references('Id')->on('NguoiTuyenSinh');
            $table->enum('SoTien', ['0', '622', '682'])->default('0');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        $schema->dropIfExists('HocVienTuyenSinh');
        $schema->dropIfExists('NguoiTuyenSinh');
    }
};
