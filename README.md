![](https://heatbadger.now.sh/github/readme/contributte/dead-code-detector/)

<p align=center>
  <a href="https://github.com/contributte/dead-code-detector/actions"><img src="https://badgen.net/github/checks/contributte/dead-code-detector/master"></a>
  <a href="https://codecov.io/gh/contributte/dead-code-detector"><img src="https://badgen.net/codecov/c/github/contributte/dead-code-detector"></a>
  <a href="https://packagist.org/packages/contributte/dead-code-detector"><img src="https://badgen.net/packagist/dm/contributte/dead-code-detector"></a>
  <a href="https://packagist.org/packages/contributte/dead-code-detector"><img src="https://badgen.net/packagist/v/contributte/dead-code-detector"></a>
</p>
<p align=center>
  <a href="https://packagist.org/packages/contributte/dead-code-detector"><img src="https://badgen.net/packagist/php/contributte/dead-code-detector"></a>
  <a href="https://github.com/contributte/dead-code-detector"><img src="https://badgen.net/github/license/contributte/dead-code-detector"></a>
  <a href="https://bit.ly/ctteg"><img src="https://badgen.net/badge/support/gitter/cyan"></a>
  <a href="https://bit.ly/cttfo"><img src="https://badgen.net/badge/support/forum/yellow"></a>
  <a href="https://contributte.org/partners.html"><img src="https://badgen.net/badge/sponsor/donations/F96854"></a>
</p>

<p align=center>
Website 🚀 <a href="https://contributte.org">contributte.org</a> | Contact 👨🏻‍💻 <a href="https://f3l1x.io">f3l1x.io</a> | Twitter 🐦 <a href="https://twitter.com/contributte">@contributte</a>
</p>

Extension for [shipmonk/dead-code-detector](https://github.com/shipmonk-rnd/dead-code-detector) that teaches it about magic calls made by Contributte libraries, so their members are not reported as dead code.

## Versions

| State  | Version | Branch   | PHPStan | Dead Code Detector | PHP     |
|--------|---------|----------|---------|--------------------|---------|
| dev    | `^0.2`  | `master` | 2.1+    | 1.5+               | `>=8.2` |
| stable | `^0.1`  | `master` | 2.1+    | 1.5+               | `>=8.2` |

## Installation

To install the latest version of `contributte/dead-code-detector` use [Composer](https://getcomposer.org).

```bash
composer require --dev contributte/dead-code-detector
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer), the extension is registered automatically. Otherwise, include both configs in your `phpstan.neon`.

```neon
includes:
	- vendor/shipmonk/dead-code-detector/rules.neon
	- vendor/contributte/dead-code-detector/extension.neon
```

## Supported libraries

The following members are considered used:

### Apitte

- Endpoint methods of `IController` classes with the `#[Path]` attribute (or the `@Path` annotation in older versions).
- Constructors of request entities referenced via `#[RequestBody(entity: ...)]`. If `containerNeonPaths` is configured, constructors are marked only when `CoreMappingPlugin` is registered, because entities are instantiated only by the mapping. Without the configuration, the mapping is assumed to be enabled.
- Writes to public properties of request entities extending `Apitte\Core\Mapping\Request\BasicEntity`, filled by `BasicEntity::factory()`.
- Reads of public properties of response entities extending `Apitte\Core\Mapping\Response\BasicEntity`, serialized by `toResponse()`.
- Constructors of type mappers (`types`) and of the entity validator (`request.validator`) configured for `CoreMappingPlugin` (requires `containerNeonPaths`).

Constructors of controllers are not handled here. Controllers are Nette DI services, see the [Contributte DI](#contributte-di) provider and the built-in Nette provider.

### Contributte DI

- Constructors of services registered by [`ResourceExtension`](https://github.com/contributte/di/blob/master/.docs/#resourceextension) (requires `containerNeonPaths`).

Classes are matched by the resource namespace and its `excludes`. The `paths` are not checked, as they usually contain dynamic parameters like `%appDir%`.

### Forms Wizard

- Step factory methods `createStep<N>()` of [`Wizard`](https://github.com/contributte/forms-wizard) subclasses, called by `Wizard::createComponent()` for the `step<N>` components.

### Messenger

- Methods called by services tagged `contributte.messenger.handler` in Nette DI configuration, in the `services` or the `decorator` section. The tag's `method` option selects the handler method; it defaults to `__invoke`.
- The class of a handler created by a factory method without a declared `type` is resolved from the return type of the method. The factory has to be in the analysed paths.
- Handlers registered by the `#[AsMessageHandler]` attribute are covered by the Symfony provider of the dead code detector.

## Configuration

Each provider is enabled automatically when its library is installed. You can enable or disable providers explicitly.

```neon
parameters:
	contributteDeadCode:
		apitte:
			enabled: true
		di:
			enabled: false
		formsWizard:
			enabled: true
		messenger:
			enabled: true
```

Apitte, Contributte DI, and Messenger providers read the Nette DI container configuration from the same option as the built-in Nette provider of the dead code detector.

```neon
parameters:
	shipmonkDeadCode:
		usageProviders:
			nette:
				containerNeonPaths:
					- %currentWorkingDirectory%/app/config/common.neon
					- %currentWorkingDirectory%/app/config/api.neon
```

## Development

See [how to contribute](https://contributte.org/contributing.html) to this package.

This package is currently maintained by:

<a href="https://github.com/Roman3349">
  <img width="80" height="80" src="https://avatars.githubusercontent.com/Roman3349?s=80">
</a>

-----

Consider to [support](https://contributte.org/partners.html) **contributte** development team.
Also thank you for using this package.
