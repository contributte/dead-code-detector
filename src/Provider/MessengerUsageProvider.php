<?php declare(strict_types = 1);

namespace Contributte\DeadCodeDetector\Provider;

use Composer\InstalledVersions;
use Contributte\DeadCodeDetector\Utils\NeonHelper;
use Nette\Neon\Entity;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMemberUsage;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMethodRef;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMethodUsage;
use ShipMonk\PHPStan\DeadCode\Graph\UsageOrigin;
use ShipMonk\PHPStan\DeadCode\Provider\ActivatableUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;
use function array_is_list;
use function array_merge;
use function is_array;
use function is_int;
use function is_string;
use function strtolower;

/**
 * @see https://github.com/contributte/messenger
 */
final readonly class MessengerUsageProvider implements ActivatableUsageProvider
{

	private const HANDLER_TAG = 'contributte.messenger.handler';

	private bool $enabled;

	/**
	 * Handler methods indexed by class name and lowercased method name.
	 * The value tells whether the method is called on subtypes of the class too,
	 * as the actual service class is not known (decorator, or a type with a factory).
	 *
	 * @var array<string, array<string, bool>>
	 */
	private array $handlerMethods;

	/**
	 * @param list<string> $containerNeonPaths
	 */
	public function __construct(?bool $enabled, array $containerNeonPaths)
	{
		$this->enabled = $enabled ?? InstalledVersions::isInstalled('contributte/messenger');
		$this->handlerMethods = $this->enabled && $containerNeonPaths !== []
			? self::findHandlerMethodsInNeon(NeonHelper::readFiles($containerNeonPaths))
			: [];
	}

	/**
	 * Extracts handler methods of services tagged by the messenger handler tag,
	 * directly or through the decorator section. Definitions of a named service are merged across files.
	 *
	 * @param list<string> $neonContents
	 * @return array<string, array<string, bool>>
	 */
	public static function findHandlerMethodsInNeon(array $neonContents): array
	{
		$services = [];
		$anonymousServices = [];
		$decorators = [];

		foreach (NeonHelper::decode($neonContents) as $decodedFile) {
			if (is_array($decodedFile['services'] ?? null)) {
				foreach ($decodedFile['services'] as $name => $service) {
					$service = self::normalizeService($service);
					if ($service === null) {
						continue;
					}

					if (is_int($name)) {
						$anonymousServices[] = $service;

						continue;
					}

					if (!isset($services[$name])) {
						$services[$name] = $service;

						continue;
					}

					$tags = array_merge(self::getTags($services[$name]), self::getTags($service));
					$services[$name] = [...$services[$name], ...$service];
					$services[$name]['tags'] = $tags;
				}
			}

			if (is_array($decodedFile['decorator'] ?? null)) {
				foreach ($decodedFile['decorator'] as $type => $decorator) {
					if (is_string($type) && is_array($decorator)) {
						$decorators[] = [$type, $decorator];
					}
				}
			}
		}

		$handlerMethods = [];

		foreach ([...$services, ...$anonymousServices] as $service) {
			$methodNames = self::findHandlerMethodNames(self::getTags($service));
			if ($methodNames === []) {
				continue;
			}

			$resolved = self::resolveServiceClass($service);
			if ($resolved !== null) {
				$handlerMethods = self::addHandlerMethods($handlerMethods, $resolved[0], $methodNames, $resolved[1]);
			}
		}

		foreach ($decorators as [$type, $decorator]) {
			$className = NeonHelper::resolveClassName($type);
			$methodNames = self::findHandlerMethodNames(self::getTags($decorator));
			if ($className !== null && $methodNames !== []) {
				$handlerMethods = self::addHandlerMethods($handlerMethods, $className, $methodNames, true);
			}
		}

		return $handlerMethods;
	}

	public function isEnabled(): bool
	{
		return $this->enabled;
	}

	/**
	 * @return list<ClassMemberUsage>
	 */
	public function getUsages(
		Node $node,
		Scope $scope,
	): array
	{
		if ($this->handlerMethods === [] || !$node instanceof InClassNode) { // @phpstan-ignore phpstanApi.instanceofAssumption
			return [];
		}

		return $this->getHandlerUsages($node->getClassReflection());
	}

	/**
	 * @return array<mixed>|null
	 */
	private static function normalizeService(mixed $service): ?array
	{
		if (is_array($service)) {
			// `factory` is an alias of `create`, the last one wins when definitions are merged
			if (isset($service['factory'])) {
				$service['create'] ??= $service['factory'];
				unset($service['factory']);
			}

			// `class` without `type` is an alias of `create`, or of `type` when the service is created by something else
			if (isset($service['class']) && !isset($service['type']) && !isset($service['imported'])) {
				$service[isset($service['create']) ? 'type' : 'create'] = $service['class'];
				unset($service['class']);
			}

			return $service;
		}

		// shorthand definition like `App\Handler` or `App\Handler(@foo)`
		if (is_string($service) || $service instanceof Entity) {
			return ['create' => $service];
		}

		return null;
	}

	/**
	 * @param array<mixed> $definition
	 * @return array<mixed>
	 */
	private static function getTags(array $definition): array
	{
		return is_array($definition['tags'] ?? null) ? $definition['tags'] : [];
	}

	/**
	 * Resolves the class of the service and whether its subtypes have to be considered.
	 * `create` is the instantiated class, `type` and `class` are only declared types next to it.
	 *
	 * @param array<mixed> $service
	 * @return array{string, bool}|null
	 */
	private static function resolveServiceClass(array $service): ?array
	{
		$factory = $service['create'] ?? null;

		if ($factory === null) {
			$className = NeonHelper::resolveClassName($service['class'] ?? $service['type'] ?? null);

			return $className === null ? null : [$className, false];
		}

		$className = NeonHelper::resolveClassName($factory);
		if ($className !== null) {
			return [$className, false];
		}

		// created by a factory method, only the declared type is known
		$className = NeonHelper::resolveClassName($service['type'] ?? $service['class'] ?? null);

		return $className === null ? null : [$className, true];
	}

	/**
	 * Returns handler methods selected by the handler tag, an empty list when the tag is missing.
	 *
	 * @param array<mixed> $tags
	 * @return list<string>
	 */
	private static function findHandlerMethodNames(array $tags): array
	{
		foreach ($tags as $tag => $options) {
			if ($options === self::HANDLER_TAG) {
				return ['__invoke'];
			}

			if ($tag !== self::HANDLER_TAG) {
				continue;
			}

			if (!is_array($options) || $options === []) {
				return ['__invoke'];
			}

			if (!array_is_list($options)) {
				return [is_string($options['method'] ?? null) ? $options['method'] : '__invoke'];
			}

			$methodNames = [];

			foreach ($options as $option) {
				if (is_array($option)) {
					$methodNames[] = is_string($option['method'] ?? null) ? $option['method'] : '__invoke';
				}
			}

			return $methodNames;
		}

		return [];
	}

	/**
	 * @param array<string, array<string, bool>> $handlerMethods
	 * @param list<string> $methodNames
	 * @return array<string, array<string, bool>>
	 */
	private static function addHandlerMethods(array $handlerMethods, string $className, array $methodNames, bool $includeSubtypes): array
	{
		foreach ($methodNames as $methodName) {
			$methodName = strtolower($methodName);
			$handlerMethods[$className][$methodName] = ($handlerMethods[$className][$methodName] ?? false) || $includeSubtypes;
		}

		return $handlerMethods;
	}

	/**
	 * Marks handler methods of the class, including inherited ones, as used.
	 *
	 * @return list<ClassMethodUsage>
	 */
	private function getHandlerUsages(ClassReflection $classReflection): array
	{
		$nativeReflection = $classReflection->getNativeReflection();
		$className = strtolower($classReflection->getName());
		$usages = [];

		foreach ($this->handlerMethods as $handlerClass => $methods) {
			$isSame = strtolower($handlerClass) === $className;

			foreach ($methods as $methodName => $includeSubtypes) {
				if (
					(!$isSame && (!$includeSubtypes || !$classReflection->is($handlerClass)))
					|| !$nativeReflection->hasMethod($methodName)
				) {
					continue;
				}

				$method = $nativeReflection->getMethod($methodName);
				$usages[] = new ClassMethodUsage(
					UsageOrigin::createVirtual($this, VirtualUsageData::withNote('Message handler called by contributte/messenger')),
					new ClassMethodRef(
						$method->getDeclaringClass()->getName(),
						$method->getName(),
						possibleDescendant: false,
					),
				);
			}
		}

		return $usages;
	}

}
