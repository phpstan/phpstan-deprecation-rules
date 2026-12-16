<?php declare(strict_types = 1);

namespace PHPStan\Rules\Deprecations;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ReadingDeprecatedHttpResponseHeaderVariableRule>
 */
class ReadingDeprecatedHttpResponseHeaderVariableRuleTest extends RuleTestCase
{

	protected function getRule(): Rule
	{
		return new ReadingDeprecatedHttpResponseHeaderVariableRule(
			new DeprecatedScopeHelper([new DefaultDeprecatedScopeResolver()]),
		);
	}

	public function testPhp85(): void
	{
		$this->analyse([__DIR__ . '/data/bug-173.php'], [
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				7,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				13,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				18,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				59,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				65,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				78,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				85,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				98,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				109,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				115,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				135,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				149,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				163,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				169,
			],
		]);
	}

	public function testPhp85VersionGuards(): void
	{
		$this->analyse([__DIR__ . '/data/bug-173-php-version.php'], [
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				8,
			],
			[
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
				15,
			],
		]);
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [
			__DIR__ . '/../../../rules.neon',
			__DIR__ . '/data/http-response-header-php85.neon',
			...parent::getAdditionalConfigFiles(),
		];
	}

}
