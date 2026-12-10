<?php

namespace Arquivei\Events\Sender\Tests;

use PHPUnit\Framework\TestCase;
use Arquivei\Events\Sender\Exporters\ExporterInterface;
use Arquivei\Events\Sender\Exporters\HeadersAwareExporterInterface;
use Arquivei\Events\Sender\Factories\LatestSchemaFactory;
use Arquivei\Events\Sender\Sender;

class SenderTest extends TestCase
{
    public function testInstanceOf()
    {
        $sender = $this->createMock(Sender::class);
        $this->assertInstanceOf(Sender::class, $sender);
    }

    public function testMethods()
    {
        $sender = $this->createMock(Sender::class);
        $this->assertTrue(method_exists($sender, 'push'));
    }

    public function testPushWithHeadersUsesHeadersAwareExporter()
    {
        $schema = (new LatestSchemaFactory())->createFromParameters('source', 'type', 1, ['id' => 'test']);
        $exporter = $this->createMock(HeadersAwareExporterInterface::class);
        $exporter->expects(self::once())
            ->method('pushWithHeaders')
            ->with($schema, 'topic', null, ['event_kind' => 'audit']);

        (new Sender($exporter))->push($schema, 'topic', null, ['event_kind' => 'audit']);
    }

    public function testPushWithHeadersFallsBackToPlainPushForPlainExporter()
    {
        $schema = (new LatestSchemaFactory())->createFromParameters('source', 'type', 1, ['id' => 'test']);
        $exporter = $this->createMock(ExporterInterface::class);
        $exporter->expects(self::once())->method('push')->with($schema, 'topic', null);

        (new Sender($exporter))->push($schema, 'topic', null, ['event_kind' => 'audit']);
    }
}
