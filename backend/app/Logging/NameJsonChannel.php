<?php
namespace App\Logging;

use Monolog\Logger;
use Monolog\Formatter\JsonFormatter;


class NameJsonChannel
{
    public function __invoke(Logger $logger)
    {
        // Cambia el nombre interno del logger para que no aparezca "local"
        $logger->setName('json_log');

        foreach ($logger->getHandlers() as $handler) {
            $handler->setFormatter(new JsonFormatter(JsonFormatter::BATCH_MODE_NEWLINES, true));
        }
    }
}
