<?php declare(strict_types = 1);

namespace PHPStan\Rules\Deprecations;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\IntegerRangeType;
use function is_string;

/**
 * @implements Rule<Variable>
 */
class ReadingDeprecatedHttpResponseHeaderVariableRule implements Rule
{

	private const PHP_8_5 = 80500;

	private DeprecatedScopeHelper $deprecatedScopeHelper;

	public function __construct(DeprecatedScopeHelper $deprecatedScopeHelper)
	{
		$this->deprecatedScopeHelper = $deprecatedScopeHelper;
	}

	public function getNodeType(): string
	{
		return Variable::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		if (!is_string($node->name) || $node->name !== 'http_response_header') {
			return [];
		}

		if ($scope->isInExpressionAssign($node) || $scope->isUndefinedExpressionAllowed($node)) {
			return [];
		}

		if ($this->deprecatedScopeHelper->isScopeDeprecated($scope)) {
			return [];
		}

		if (!IntegerRangeType::fromInterval(self::PHP_8_5, null)->isSuperTypeOf($scope->getPhpVersion()->getType())->yes()) {
			return [];
		}

		if ($node->getAttribute(HttpResponseHeaderFetchVisitor::ATTRIBUTE_NAME) === true) {
			return [];
		}

		return [
			RuleErrorBuilder::message(
				'The predefined locally scoped $http_response_header variable is deprecated, call http_get_last_response_headers() instead.',
			)->identifier('variable.deprecated')->build(),
		];
	}

}
