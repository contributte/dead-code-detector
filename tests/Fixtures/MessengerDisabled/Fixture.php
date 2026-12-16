<?php declare(strict_types = 1);

namespace Tests\Fixtures\MessengerDisabled;

final class Message
{
}

final class TaggedHandler
{

	public function handle(Message $message): void // error: Unused Tests\Fixtures\MessengerDisabled\TaggedHandler::handle
	{
	}

}