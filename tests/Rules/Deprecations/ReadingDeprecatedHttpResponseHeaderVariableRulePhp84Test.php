<?php declare(strict_types = 1);

namespace PHPStan\Rules\Deprecations;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ReadingDeprecatedHttpResponseHeaderVariableRule>
 */
class ReadingDeprecatedHttpResponseHeaderVariableRulePhp84Test extends RuleTestCase
{

	protected function getRule(): Rule
	{
		return new ReadingDeprecatedHttpResponseHeaderVariableRule(
			new DeprecatedScopeHelper([new DefaultDeprecatedScopeResolver()]),
		);
	}

	public function testPhp84(): void
	{
		$this->analyse([__DIR__ . '/data/bug-173.php'], []);
	}

	public function testPhp84VersionGuards(): void
	{
		$this->analyse([__DIR__ . '/data/bug-173-php-version.php'], [
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				8,
			],
		]);
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [
			__DIR__ . '/../../../rules.neon',
			__DIR__ . '/data/http-response-header-php84.neon',
			...parent::getAdditionalConfigFiles(),
		];
	}

}
