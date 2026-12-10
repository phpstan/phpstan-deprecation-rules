<?php declare(strict_types = 1);

namespace PHPStan\Rules\Deprecations;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use function defined;
use const PHP_VERSION_ID;

/**
 * @extends RuleTestCase<FetchingDeprecatedConstRule>
 */
class FetchingDeprecatedConstRuleTest extends RuleTestCase
{

	protected function getRule(): Rule
	{
		return new FetchingDeprecatedConstRule(
			$this->createReflectionProvider(),
			new DeprecatedScopeHelper([new DefaultDeprecatedScopeResolver()]),
		);
	}

	public function testFetchingDeprecatedConst(): void
	{
		if (!defined('FILTER_FLAG_SCHEME_REQUIRED') || !defined('FILTER_FLAG_HOST_REQUIRED')) {
			$this->markTestSkipped('Required constants are not available, PHP≥8?');
		}

		$expectedErrors = [];
		$expectedErrors[] = [
			'Use of constant FILTER_FLAG_SCHEME_REQUIRED is deprecated.',
			5,
		];
		$expectedErrors[] = [
			'Use of constant FILTER_FLAG_HOST_REQUIRED is deprecated.',
			6,
		];
		$expectedErrors[] = [
			'Use of constant FILTER_FLAG_SCHEME_REQUIRED is deprecated.',
			7,
		];
		$expectedErrors[] = [
			'Use of constant FILTER_FLAG_HOST_REQUIRED is deprecated.',
			8,
		];
		$expectedErrors[] = [
			'Use of constant FILTER_FLAG_SCHEME_REQUIRED is deprecated.',
			37,
		];
		$expectedErrors[] = [
			'Use of constant FILTER_FLAG_HOST_REQUIRED is deprecated.',
			38,
		];

		require_once __DIR__ . '/data/fetching-deprecated-const-definition.php';
		$this->analyse(
			[__DIR__ . '/data/fetching-deprecated-const.php'],
			$expectedErrors,
		);
	}

	public function testFetchingDeprecatedConstWithDescription(): void
	{
		require_once __DIR__ . '/data/fetching-deprecated-const-with-description-definition.php';
		$this->analyse(
			[__DIR__ . '/data/fetching-deprecated-const-with-description.php'],
			[
				[
					"Use of constant FetchingDeprecatedConstWithDescription\\DEPRECATED_WITH_DESCRIPTION is deprecated:\nin 1.2.0 and is removed from 2.0.0. Use SomeClass::NEW_ONE instead.",
					5,
				],
				[
					"Use of constant FetchingDeprecatedConstWithDescription\\DEPRECATED_WITH_DESCRIPTION is deprecated:\nin 1.2.0 and is removed from 2.0.0. Use SomeClass::NEW_ONE instead.",
					6,
				],
			],
		);
	}

	public function testEstrictWithVersionGuard(): void
	{
		$errors = [];
		if (PHP_VERSION_ID >= 80400) {
			$errors = [
				[
					'Use of constant E_STRICT is deprecated.',
					7,
				],
				[
					'Use of constant E_STRICT is deprecated.',
					18,
				],
			];
		}

		require_once __DIR__ . '/data/bug-162.php';
		$this->analyse(
			[__DIR__ . '/data/bug-162.php'],
			$errors,
		);
	}

	public function testFetchingDeprecatedPhp86Constants(): void
	{
		$errors = [];
		if (PHP_VERSION_ID >= 80600) {
			if (!defined('MB_ONIGURUMA_VERSION') || !defined('SORT_LOCALE_STRING')) {
				$this->markTestSkipped('Required constants are not available.');
			}

			$errors = [
				[
					'Use of constant MB_ONIGURUMA_VERSION is deprecated.',
					5,
				],
				[
					'use one of the Collator::*sort*() methods instead',
					6,
				],
			];
		}

		$this->analyse(
			[__DIR__ . '/data/fetching-deprecated-const-php86.php'],
			$errors,
		);
	}

}
