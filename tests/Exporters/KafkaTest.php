<?php

namespace Arquivei\Events\Sender\Tests\Exporters;

use Arquivei\Events\Sender\Factories\LatestSchemaFactory;
use PHPUnit\Framework\TestCase;
use Arquivei\Events\Sender\Exporters\Kafka;

class KafkaTest extends TestCase
{
    public function testInstanceOf()
    {
        $kafka = $this->createMock(Kafka::class);
        $this->assertInstanceOf(Kafka::class, $kafka);
    }

    public function testMethods()
    {
        $kafka = $this->createMock(Kafka::class);
        $this->assertTrue(method_exists($kafka, 'push'));
        $this->assertTrue(method_exists($kafka, 'setConf'));
    }

    private function kafkaWithTopic($topic): Kafka
    {
        $producer = $this->getMockBuilder(\stdClass::class)->addMethods(['newTopic'])->getMock();
        $producer->method('newTopic')->willReturn($topic);

        $kafka = (new \ReflectionClass(Kafka::class))->newInstanceWithoutConstructor();
        $property = new \ReflectionProperty(Kafka::class, 'producer');
        $property->setAccessible(true);
        $property->setValue($kafka, $producer);

        return $kafka;
    }

    private function schema()
    {
        return (new LatestSchemaFactory())->createFromParameters('source', 'type', 1, ['id' => 'test']);
    }

    public function testPushWithHeadersCallsProducev()
    {
        $topic = $this->createMock(\RdKafka\ProducerTopic::class);
        $topic->expects(self::once())
            ->method('producev')
            ->with(RD_KAFKA_PARTITION_UA, 0, self::isType('string'), 'key', ['event_kind' => 'audit']);
        $topic->expects(self::never())->method('produce');

        $this->kafkaWithTopic($topic)->pushWithHeaders($this->schema(), 'topic', 'key', ['event_kind' => 'audit']);
    }

    public function testPushWithoutHeadersKeepsProduce()
    {
        $topic = $this->createMock(\RdKafka\ProducerTopic::class);
        $topic->expects(self::once())->method('produce');
        $topic->expects(self::never())->method('producev');

        $this->kafkaWithTopic($topic)->push($this->schema(), 'topic', 'key');
    }

    public function testInvalidHeadersAreRejected()
    {
        $topic = $this->createMock(\RdKafka\ProducerTopic::class);
        $topic->expects(self::never())->method('producev');

        $this->expectException(\InvalidArgumentException::class);

        $this->kafkaWithTopic($topic)->pushWithHeaders($this->schema(), 'topic', 'key', ['event_kind' => 1]);
    }
}
