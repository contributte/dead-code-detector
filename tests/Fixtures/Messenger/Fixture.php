<?php declare(strict_types = 1);

namespace Tests\Fixtures\Messenger;

final class Message
{
}

final class TaggedHandler
{

	public function process(Message $message): void
	{
	}

	public function unused(): void // error: Unused Tests\Fixtures\Messenger\TaggedHandler::unused
	{
	}

}

final class DefaultHandler
{

	public function __invoke(Message $message): void
	{
	}

	public function unused(): void // error: Unused Tests\Fixtures\Messenger\DefaultHandler::unused
	{
	}
}

final class MultipleHandler
{

	public function first(Message $message): void
	{
	}

	public function second(Message $message): void
	{
	}

	public function unused(): void // error: Unused Tests\Fixtures\Messenger\MultipleHandler::unused
	{
	}

}
abstract class BaseHandler
{

	public function __invoke(Message $message): void
	{
	}

	public function unused(): void // error: Unused Tests\Fixtures\Messenger\BaseHandler::unused
	{
	}

}

final class InheritedHandler extends BaseHandler
{
}

interface HandlerInterface
{

	public function __invoke(Message $message): void;

}

final class ImplementationHandler implements HandlerInterface
{

	public function __invoke(Message $message): void
	{
	}

}

interface FactoryMethodHandlerInterface
{

	public function __invoke(Message $message): void;

}

final class FactoryMethodHandler implements FactoryMethodHandlerInterface
{

	public function __invoke(Message $message): void
	{
	}

}

final class SplitHandler
{

	public function __invoke(Message $message): void
	{
	}

}

interface DecoratedHandler
{
}

final class FirstDecoratedHandler implements DecoratedHandler
{

	public function handle(Message $message): void
	{
	}

	public function unused(): void // error: Unused Tests\Fixtures\Messenger\FirstDecoratedHandler::unused
	{
	}

}

final class SecondDecoratedHandler implements DecoratedHandler
{

	public function handle(Message $message): void
	{
	}

}
