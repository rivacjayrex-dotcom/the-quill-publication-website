<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('editorial_board_members', function (Blueprint $table) {
            $table->string('hierarchy', 20)->default('staff')->after('position');
            $table->foreignId('reports_to_member_id')
                ->nullable()
                ->after('hierarchy')
                ->constrained('editorial_board_members')
                ->nullOnDelete();
        });

        DB::table('editorial_board_members')
            ->whereIn(DB::raw('LOWER(position)'), [
                'editor-in-chief',
                'associate editor-in-chief',
                'managing editor',
                'circulation editor',
            ])
            ->update(['hierarchy' => 'executive']);

        DB::table('editorial_board_members')
            ->whereIn(DB::raw('LOWER(position)'), [
                'head writer',
                'head photojournalist',
                'head videographer',
                'head layout artists',
                'head cartoonist',
            ])
            ->update(['hierarchy' => 'head']);

        DB::table('editorial_board_members')
            ->whereIn(DB::raw('LOWER(position)'), ['moderator', 'adviser', 'moderator/adviser'])
            ->update(['hierarchy' => 'adviser']);
    }

    public function down(): void
    {
        Schema::table('editorial_board_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reports_to_member_id');
            $table->dropColumn('hierarchy');
        });
    }
};
