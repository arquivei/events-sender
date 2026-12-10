<?php

namespace Arquivei\Events\Sender\Exporters;

use Arquivei\Events\Sender\Schemas\BaseSchema;

/**
 * Exporter capaz de enviar headers junto com a mensagem (ex.: headers Kafka).
 *
 * Exporters que não implementam esta interface continuam funcionando e
 * simplesmente enviam a mensagem sem headers.
 */
interface HeadersAwareExporterInterface extends ExporterInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function pushWithHeaders(BaseSchema $message, string $stream, ?string $key, array $headers): void;
}
