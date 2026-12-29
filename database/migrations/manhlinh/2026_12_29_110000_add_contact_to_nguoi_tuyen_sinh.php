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
        Schema::connection($this->getConnection())->table('NguoiTuyenSinh', function (Blueprint $table) {
            $table->string('SDT', 25)->nullable();
            $table->string('DiaChi', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->table('NguoiTuyenSinh', function (Blueprint $table) {
            $table->dropColumn(['SDT', 'DiaChi']);
        });
    }
};
