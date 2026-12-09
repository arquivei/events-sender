# Events Sender
Applications events sender

## Install

    composer require arquivei/events-sender
    
## Usage

Create your exporter and pass for Sender class

You can use the entities schemas:
```php
<?php

$exporter = new \Arquivei\Events\Sender\Exporters\File('filePath');

$sender = new \Arquivei\Events\Sender\Sender($exporter);

/**
 * @param \Arquivei\Events\Sender\Schemas\ClassicSchema $schema
 * @param string $stream
 */
$sender->push($schema, $stream);
```

```php
<?php

$exporter = new \Arquivei\Events\Sender\Exporters\File('filePath');

$sender = new \Arquivei\Events\Sender\Sender($exporter);

/**
 * @param \Arquivei\Events\Sender\Schemas\LatestSchema $schema
 * @param string $stream
 */
$sender->push($schema, $stream);
```
Or use the factories:
```php
<?php

$exporter = new \Arquivei\Events\Sender\Exporters\File('filePath');

$sender = new \Arquivei\Events\Sender\Sender($exporter);

/**
 * @param \Arquivei\Events\Sender\Factories\LatestSchemaFactory $schema
 * @param string $stream
 */
$sender->push($schema, $stream);
```

```php
<?php

$exporter = new \Arquivei\Events\Sender\Exporters\File('filePath');

$sender = new \Arquivei\Events\Sender\Sender($exporter);

/**
 * @param \Arquivei\Events\Sender\Factories\ClassicSchemaFactory $schema
 * @param string $stream
 */
$sender->push($schema, $stream);
```

## Headers (Kafka)

`Sender::push()` and `Pusher::push()` accept an optional fourth argument with message headers.
Only exporters implementing `HeadersAwareExporterInterface` (currently `Kafka`) send them, using
`producev`; other exporters ignore the headers and behave exactly as before. Without headers the
Kafka exporter keeps calling `produce`, so existing callers are unchanged.

```php
<?php

$sender->push($schema, $stream, $key, ['event_kind' => 'audit']);
```

Headers must be a map of non-empty string name => string value, otherwise an
`\InvalidArgumentException` is thrown before anything is sent. Requires `ext-rdkafka` with
`ProducerTopic::producev` (rdkafka >= 4.1).

## Important

- Pass your exporters in order to, if the first one fails, the second be called.
- To call only one exporter configure only one of them.

## Run Tests

`$ vendor/phpunit/phpunit/phpunit tests`
