<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Bot\Contracts;

use Emam\WhatsappManager\WhatsappManager;

interface ActionInterface
{
    /**
     * Execute the action.
     *
     * @param WhatsappManager $manager
     * @param array $message The incoming webhook message payload
     * @return void
     */
    public function execute(WhatsappManager $manager, array $message): void;
}
