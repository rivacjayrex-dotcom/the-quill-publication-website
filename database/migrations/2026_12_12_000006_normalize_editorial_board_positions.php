<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_board_positions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('hierarchy', 20);
            $table->timestamps();
            $table->unique(['title', 'hierarchy']);
        });

        $legacyPositions = DB::table('editorial_board_members')
            ->select('position', 'hierarchy')
            ->distinct()
            ->get();

        foreach ($legacyPositions as $legacyPosition) {
            DB::table('editorial_board_positions')->insertOrIgnore([
                'title' => trim($legacyPosition->position),
                'hierarchy' => $legacyPosition->hierarchy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('editorial_board_members', function (Blueprint $table) {
            $table->foreignId('position_id')
                ->nullable()
                ->after('editorial_board_id')
                ->constrained('editorial_board_positions')
                ->restrictOnDelete();
        });

        foreach ($legacyPositions as $legacyPosition) {
            $positionId = DB::table('editorial_board_positions')
                ->where('title', trim($legacyPosition->position))
                ->where('hierarchy', $legacyPosition->hierarchy)
                ->value('id');

            DB::table('editorial_board_members')
                ->where('position', $legacyPosition->position)
                ->where('hierarchy', $legacyPosition->hierarchy)
                ->update(['position_id' => $positionId]);
        }

        if (DB::table('editorial_board_members')->whereNull('position_id')->exists()) {
            throw new \RuntimeException('Some editorial board members could not be assigned a normalized position.');
        }

        Schema::table('editorial_board_members', function (Blueprint $table) {
            $table->foreignId('position_id')->nullable(false)->change();
            $table->dropColumn(['position', 'hierarchy']);
        });
    }

    public function down(): void
    {
        Schema::table('editorial_board_members', function (Blueprint $table) {
            $table->string('position', 150)->nullable();
            $table->string('hierarchy', 20)->nullable();
        });

        $members = DB::table('editorial_board_members')
            ->join('editorial_board_positions', 'editorial_board_members.position_id', '=', 'editorial_board_positions.id')
            ->select('editorial_board_members.id', 'editorial_board_positions.title', 'editorial_board_positions.hierarchy')
            ->get();

        foreach ($members as $member) {
            DB::table('editorial_board_members')
                ->where('id', $member->id)
                ->update([
                    'position' => $member->title,
                    'hierarchy' => $member->hierarchy,
                ]);
        }

        Schema::table('editorial_board_members', function (Blueprint $table) {
            $table->string('position', 150)->nullable(false)->change();
            $table->string('hierarchy', 20)->nullable(false)->default('staff')->change();
            $table->dropConstrainedForeignId('position_id');
        });

        Schema::dropIfExists('editorial_board_positions');
    }
};
