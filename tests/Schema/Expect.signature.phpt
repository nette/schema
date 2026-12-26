<?php declare(strict_types=1);

use Nette\Schema\{Expect, Processor};
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('checks the signature without invoking the callback', function () {
	$schema = Expect::signature(fn(int $level): string => '');
	$callback = fn(int|string $level, bool $verbose = false): string => throw new Exception;
	Assert::same($callback, (new Processor)->process($schema, $callback));
	Assert::same(null, (new Processor)->process($schema->nullable(), null));

	foreach ([
		fn(string $level): string => '',
		fn(int $level): ?string => null,
		fn(int $level, bool $verbose): string => '',
		fn(int &$level): string => '',
		fn(): string => '',
	] as $invalid) {
		checkValidationErrors(function () use ($schema, $invalid) {
			(new Processor)->process($schema, $invalid);
		}, ["Failed assertion 'callback signature' for item with value object Closure."]);
	}
});


test('accepts named functions, array callables and variadic callbacks', function () {
	$schema = Expect::signature(fn(string $s): int => 0);
	foreach ([
		'strlen',
		[Nette\Utils\Strings::class, 'length'],
		fn(string ...$args): int => 0,
	] as $callback) {
		Assert::same($callback, (new Processor)->process($schema, $callback));
	}
});


test('checks every position covered by a variadic parameter', function () {
	$schema = Expect::signature(fn(string ...$args): int => 0);
	$callback = fn(int $n = 0, string ...$args): int => 0;
	checkValidationErrors(function () use ($schema, $callback) {
		(new Processor)->process($schema, $callback);
	}, ["Failed assertion 'callback signature' for item with value object Closure."]);
});
