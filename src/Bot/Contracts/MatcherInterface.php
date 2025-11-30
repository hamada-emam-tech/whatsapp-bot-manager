<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Bot\Contracts;

interface MatcherInterface
{
    /**
     * Check if the incoming message matches the criteria.
     *
     * @param array $message The incoming webhook message payload
     * @return bool
     */
    public function matches(array $message): bool;
}
