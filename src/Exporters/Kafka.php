<?php

namespace Arquivei\Events\Sender\Exporters;

use Arquivei\Events\Sender\Exceptions\FailedSenderToKafkaException;
use Arquivei\Events\Sender\Schemas\BaseSchema;

class Kafka implements HeadersAwareExporterInterface
{
    private $topic;
    private $stream;
    private $producer;
    private $timeout;

    public function __construct(array $config)
    {
        $this->producer = new \RdKafka\Producer($this->setConf($config));
        $this->timeout = $config['flush_timeout'] ?? 30000;
    }

    public function push(BaseSchema $schema, string $stream, ?string $key): void
    {
        $this->pushWithHeaders($schema, $stream, $key, []);
    }

    /**
     * @param array<string, string> $headers
     */
    public function pushWithHeaders(BaseSchema $schema, string $stream, ?string $key, array $headers): void
    {
        $headers = $this->normalizeHeaders($headers);

        try {
            $topic = $this->getTopic($stream);
            $payload = $schema->getParser()->toJson();

            if ($headers === []) {
                $topic->produce(RD_KAFKA_PARTITION_UA, 0, $payload, $key);
            } else {
                $topic->producev(RD_KAFKA_PARTITION_UA, 0, $payload, $key, $headers);
            }

            if (method_exists($this->producer, 'flush')) {
                $this->producer->flush($this->timeout);
            }
        } catch (\Exception $exception) {
            throw new FailedSenderToKafkaException(
                'Failed to push message to Kafka: ' . $exception->getMessage(),
                $exception
            );
        }
    }

    /**
     * Headers Kafka são pares string => string; qualquer outro tipo é rejeitado
     * para não enviar um header silenciosamente diferente do pretendido.
     *
     * @param array<mixed> $headers
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        foreach ($headers as $name => $value) {
            if (!is_string($name) || $name === '' || !is_string($value)) {
                throw new \InvalidArgumentException('Kafka headers must be a map of non-empty string name => string value');
            }
        }

        return $headers;
    }

    private function setConf(array $config): \RdKafka\Conf
    {
        $conf = new \RdKafka\Conf();
        $conf->set('compression.codec', 'gzip');
        $conf->set('metadata.broker.list', $config['kafka_brokers']);
        $conf->set('security.protocol', $config['security_protocol']);
        $conf->set('acks', 'all');
        $conf->set('sasl.mechanisms', $config['sasl_mechanisms']);
        $conf->set('sasl.username', $config['sasl_username']);
        $conf->set('sasl.password', $config['sasl_password']);

        if (isset($config['ssl_ca_location']) && $config['ssl_ca_location'] !== '') {
            $conf->set('ssl.ca.location', $config['ssl_ca_location']);
        }

        if (isset($config['message_max_bytes']) && $config['message_max_bytes'] !== '') {
            $conf->set('message.max.bytes', $config['message_max_bytes']);
        }
        
        return $conf;
    }

    private function getTopic(string $stream): \RdKafka\ProducerTopic
    {
        if ($this->stream !== $stream || is_null($this->topic)) {
            $this->stream = $stream;
            $this->topic = $this->producer->newTopic($stream);
            return $this->topic;
        }

        return $this->topic;
    }
}
