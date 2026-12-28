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
	'create overridden by factory in another file' => [
		[
			<<<'NEON'
				services:
					handler:
						create: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						factory: App\OtherHandler
				NEON,
		],
		['App\\OtherHandler' => ['__invoke' => false]],
	],
	'factory overridden by create in another file' => [
		[
			<<<'NEON'
				services:
					handler:
						factory: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						create: App\OtherHandler
				NEON,
		],
		['App\\OtherHandler' => ['__invoke' => false]],
	],
	'factory overridden by factory in another file' => [
		[
			<<<'NEON'
				services:
					handler:
						factory: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						factory: App\OtherHandler
				NEON,
		],
		['App\\OtherHandler' => ['__invoke' => false]],
	],
	'shorthand overridden by factory in another file' => [
		[
			<<<'NEON'
				services:
					handler: App\Handler
				NEON,
			<<<'NEON'
				services:
					handler:
						factory: App\OtherHandler(@foo)
						tags: [contributte.messenger.handler]
				NEON,
		],
		['App\\OtherHandler' => ['__invoke' => false]],
	],
	'factory kept when another file adds only type' => [
		[
			<<<'NEON'
				services:
					handler:
						factory: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						type: App\HandlerInterface
				NEON,
		],
		['App\\Handler' => ['__invoke' => false]],
	],
	'class overridden by factory in another file' => [
		[
			<<<'NEON'
				services:
					handler:
						class: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						factory: App\OtherHandler
				NEON,
		],
		['App\\OtherHandler' => ['__invoke' => false]],
	],
	'create overridden by class in another file' => [
		[
			<<<'NEON'
				services:
					handler:
						create: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						class: App\OtherHandler
				NEON,
		],
		['App\\OtherHandler' => ['__invoke' => false]],
	],
	'create overridden by factory method in another file' => [
		[
			<<<'NEON'
				services:
					handler:
						type: App\HandlerInterface
						create: App\Handler
						tags: [contributte.messenger.handler]
				NEON,
			<<<'NEON'
				services:
					handler:
						factory: @factory::create()
				NEON,
		],
		['App\\HandlerInterface' => ['__invoke' => true]],
	],
	'factory preferred over type' => [
		[<<<'NEON'
			services:
				handler:
					type: App\HandlerInterface
					factory: App\Handler(@foo)
					tags:
						- contributte.messenger.handler
			NEON],
		['App\\Handler' => ['__invoke' => false]],
	],
	'legacy factory method falls back to class with subtypes' => [
		[<<<'NEON'
			services:
				-
					class: App\HandlerInterface
					factory: @factory::create()
					tags:
						- contributte.messenger.handler
			NEON],
		['App\\HandlerInterface' => ['__invoke' => true]],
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
