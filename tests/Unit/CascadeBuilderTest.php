<?php

use Hobosoft\Library\Logger\CascadeBuilder;
use Hobosoft\Library\Logger\Exceptions\InvalidArgumentException;
use Hobosoft\Library\Logger\Filters\NoFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\PassthruHandler;
use Hobosoft\Library\Logger\Handlers\ProcessorHandler;
use Hobosoft\Library\Logger\Processors\ChannelProcessor;
use Hobosoft\Library\Logger\Handlers\BufferHandler;

it('ignores items until it imitates a handler', function () {
    $builder = new CascadeBuilder();

    expect($builder->isImitating())->toBeFalse()
        ->and($builder->handle(logItem()))->toBeFalse();
});

it('rejects method calls until it imitates a handler', function () {
    (new CascadeBuilder())->setOutputDestination(new CollectingWriter());
})->throws(BadMethodCallException::class, 'imitation has not been enabled yet');

it('forwards items and method calls to the imitated handler', function () {
    $builder = (new CascadeBuilder())->imitate(new ProcessorHandler('p', [new ChannelProcessor('app')]));
    $builder->setOutputDestination($out = new CollectingWriter());
    $builder->handle(logItem('hi'));

    expect($out->items[0]->context['channel'])->toBe('app');
});

it('rejects methods the imitated handler lacks', function () {
    (new CascadeBuilder())->imitate(new PassthruHandler())->nope();
})->throws(BadMethodCallException::class, 'Method nope does not exist');

it('instantiates handler class names with the imitation name', function () {
    $builder = (new CascadeBuilder())->imitate(PassthruHandler::class);

    expect($builder->getImitatedHandler())->toBeInstanceOf(PassthruHandler::class)
        ->and($builder->getName())->toBe(CascadeBuilder::IMITATE_HANDLER_NAME);
});

it('finds the end of the cascade', function () {
    $builder = (new CascadeBuilder())->imitate(new PassthruHandler('a'));
    $builder->setOutputDestination($b = new PassthruHandler('b'));
    $b->setOutputDestination($end = new CollectingWriter());

    expect($builder->getCascadeEnd())->toBe($end)
        ->and((new CascadeBuilder())->getCascadeEnd())->toBeNull();
});

it('propagates lifecycle calls to the imitated handler', function () {
    $builder = (new CascadeBuilder())->imitate(new PassthruHandler());
    $builder->setOutputDestination($out = new CollectingWriter());

    $builder->flush();
    $builder->close();
    $builder->reset();

    expect([$out->flushed, $out->closed, $out->resets])->toBe([1, 1, 1]);
});

it('registers named cascade parts', function () {
    $builder = new CascadeBuilder();
    $buffer = $builder->add('buffer', BufferHandler::class);
    $builder->add('line', new LineFormatter());
    $builder->add('all', new NoFilter());

    expect($buffer)->toBeInstanceOf(BufferHandler::class)
        ->and($buffer->getName())->toBe('buffer')
        ->and($builder->get('buffer'))->toBe($buffer)
        ->and($builder->get('line'))->toBeInstanceOf(LineFormatter::class)
        ->and($builder->get('missing'))->toBeNull();
});

it('rejects registering objects that are not cascade parts', function () {
    (new CascadeBuilder())->add('nope', new stdClass());
})->throws(InvalidArgumentException::class);
