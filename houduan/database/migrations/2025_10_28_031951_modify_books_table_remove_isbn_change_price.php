<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            // 删除ISBN字段
            $table->dropColumn('isbn');
            
            // 修改价格字段类型为整数类型
            $table->integer('price')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            // 恢复ISBN字段
            $table->string('isbn')->nullable();
            
            // 恢复价格字段类型为带小数的类型
            $table->decimal('price', 10, 2)->change();
        });
    }
};