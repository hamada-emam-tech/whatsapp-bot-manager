<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Bot\Contracts;

interface HandlerInterface
{
    public function getMatcher(): MatcherInterface;
    public function getAction(): ActionInterface;
}
