<?php

namespace App\Console\Commands;

use App\Models\ChatbotAnswer;
use App\Models\ChatbotFlow;
use App\Services\ChatbotLogic;
use Illuminate\Console\Command;

/**
 * php artisan chatbot:seed
 * Puts the starter FAQ answers and the guided "check a date" flow into MongoDB.
 * Safe to run twice: it only fills a collection that is still empty.
 */
class ChatbotSeed extends Command
{
    protected $signature = 'chatbot:seed';

    protected $description = 'Add the starter chatbot answers and guided flow (only if none exist)';

    public function handle(): int
    {
        if (ChatbotAnswer::count() === 0) {
            foreach (ChatbotLogic::defaultAnswers() as $i => $row) {
                ChatbotAnswer::create($row + ['sort' => $i + 1]);
            }
            $this->info(count(ChatbotLogic::defaultAnswers()) . ' starter answers added.');
        } else {
            $this->line('Answers already exist: nothing added.');
        }

        if (ChatbotFlow::count() === 0) {
            foreach (ChatbotLogic::defaultFlows() as $flow) {
                ChatbotFlow::create($flow);
            }
            $this->info('Starter guided flow added.');
        } else {
            $this->line('Flows already exist: nothing added.');
        }

        return self::SUCCESS;
    }
}
