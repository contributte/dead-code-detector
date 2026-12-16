<?php declare(strict_types = 1);

namespace Tests\Cases\Provider;

use Contributte\DeadCodeDetector\Provider\MessengerUsageProvider;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

$cases = [
	'class and explicit method' => [
		[<<<'NEON'
			services:
				handler:
					class: App\Handler
					tags:
						contributte.messenger.handler:
							method: process
			NEON],
		['App\\Handler' => ['process' => false]],
	],
	'type and default method' => [
		[<<<'NEON'
			services:
				handler:
					type: App\Handler
					tags:
						- contributte.messenger.handler
			NEON],
		['App\\Handler' => ['__invoke' => false]],
	],
	'multiple methods' => [
		[<<<'NEON'
			services:
				handler:
					create: App\Handler
					tags:
						contributte.messenger.handler:
							- method: first
							- method: second
			NEON],
		['App\\Handler' => ['first' => false, 'second' => false]],
	],
	'multiple methods with default' => [
		[<<<'NEON'
			services:
				handler:
					class: App\Handler
					tags:
						contributte.messenger.handler:
							- method: process
							- []
			NEON],
		['App\\Handler' => ['process' => false, '__invoke' => false]],
	],
	'create preferred over type' => [
		[<<<'NEON'
			services:
				handler:
					type: App\HandlerInterface
					create: App\Handler(@foo)
					tags:
						- contributte.messenger.handler
			NEON],
		['App\\Handler' => ['__invoke' => false]],
	],
	'legacy factory' => [
		[<<<'NEON'
			services:
				handler:
					factory: App\Handler
					tags:
						- contributte.messenger.handler
			NEON],
		['App\\Handler' => ['__invoke' => false]],
	],
	'factory method falls back to type with subtypes' => [
		[<<<'NEON'
			services:
				handler:
					type: App\HandlerInterface
					create: @factory::create()
					tags:
						- contributte.messenger.handler
			NEON],
		['App\\HandlerInterface' => ['__invoke' => true]],
	],
	'anonymous service' => [
		[<<<'NEON'
			services:
				-
					create: App\Handler
					tags: [contributte.messenger.handler]
			NEON],
		['App\\Handler' => ['__invoke' => false]],
	],
	'definition merged across files' => [
		[
			<<<'NEON'
				services:
					handler: App\Handler
				NEON,
			<<<'NEON'
				services:
					handler:
						tags:
							contributte.messenger.handler:
								method: process
				NEON,
		],
		['App\\Handler' => ['process' => false]],
	],
	'decorator' => [
		[<<<'NEON'
			decorator:
				App\MessageHandler:
					tags:
						contributte.messenger.handler:
							method: handle
			NEON],
		['App\\MessageHandler' => ['handle' => true]],
	],
	'unrelated tag' => [
		[<<<'NEON'
			services:
				handler:
					class: App\Handler
					tags:
						other.tag: true
			decorator:
				App\MessageHandler:
					tags: [other.tag]
			NEON],
		[],
	],
];

foreach ($cases as $name => [$neonContents, $expected]) {
	Toolkit::test(static function () use ($name, $neonContents, $expected): void {
		Assert::same($expected, MessengerUsageProvider::findHandlerMethodsInNeon($neonContents), $name);
	});
}
