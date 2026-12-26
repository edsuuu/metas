<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O visitante verificado por código responde o chamado sem ter conta.
     */
    public function up(): void
    {
        Schema::table('support_ticket_replies', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    /**
     * Falha se já houver resposta de visitante: voltar atrás não pode apagar conversa.
     */
    public function down(): void
    {
        Schema::table('support_ticket_replies', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
