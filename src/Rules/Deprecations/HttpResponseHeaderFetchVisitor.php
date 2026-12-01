<?php declare(strict_types = 1);

namespace PHPStan\Rules\Deprecations;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp\Coalesce as AssignCoalesce;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\NodeVisitorAbstract;
use function array_pop;
use function count;
use function is_array;
use function is_string;

/**
 * Tracks whether $http_response_header has already been shadowed in the current
 * op array by a parameter or prior write (BP_VAR_W).
 */
class HttpResponseHeaderFetchVisitor extends NodeVisitorAbstract
{

	public const ATTRIBUTE_NAME = 'httpResponseHeaderShadowed';

	/** @var bool[] */
	private array $assignedStack = [];

	/** @var Node[] */
	private array $nodeStack = [];

	/**
	 * @param Node[] $nodes
	 */
	public function beforeTraverse(array $nodes)
	{
		$this->assignedStack = [false];
		$this->nodeStack = [];

		return null;
	}

	/**
	 * @param Node[] $nodes
	 */
	public function afterTraverse(array $nodes)
	{
		$this->assignedStack = [];
		$this->nodeStack = [];

		return null;
	}

	public function enterNode(Node $node)
	{
		if ($node instanceof FunctionLike) {
			$this->assignedStack[] = $this->parametersShadowTheVariable($node);
		}

		if ($node instanceof Variable && is_string($node->name) && $node->name === 'http_response_header') {
			$this->trackVariable($node);
		}

		$this->nodeStack[] = $node;

		return null;
	}

	public function leaveNode(Node $node)
	{
		if (
			($node instanceof Assign || $node instanceof AssignRef)
			&& ($node->var instanceof Array_ || $node->var instanceof List_)
			&& $this->subtreeContainsName($node->var)
		) {
			// list() compiles the right-hand side before the writes.
			$this->markAssigned();
		}

		if ($node instanceof AssignCoalesce && $this->subtreeContainsName($node->var)) {
			// ??= reads with BP_VAR_IS, evaluates the default, then writes.
			$this->markAssigned();
		}

		if ($node instanceof FunctionLike) {
			array_pop($this->assignedStack);
		}

		array_pop($this->nodeStack);

		return null;
	}

	private function trackVariable(Variable $node): void
	{
		$write = $this->enclosingWrite($node);
		if ($write === 'assign' && !$this->listAssignment()) {
			// A simple or dim write is compiled before the right-hand side.
			$this->markAssigned();
			return;
		}
		if ($write === 'assignRefRhs' || $write === 'foreachWrite' || $write === 'catchVar') {
			$this->markAssigned();
			return;
		}
		if ($write === 'assign') {
			return;
		}

		if ($this->isAssigned()) {
			$node->setAttribute(self::ATTRIBUTE_NAME, true);
		}
	}

	private function parametersShadowTheVariable(FunctionLike $function): bool
	{
		foreach ($function->getParams() as $param) {
			if ($param->var instanceof Variable && $param->var->name === 'http_response_header') {
				return true;
			}
		}

		return false;
	}

	private function enclosingWrite(Variable $node): ?string
	{
		$child = $node;
		for ($i = count($this->nodeStack) - 1; $i >= 0; $i--) {
			$parent = $this->nodeStack[$i];
			if ($parent instanceof FunctionLike) {
				return null;
			}
			if ($parent instanceof Assign || $parent instanceof AssignRef) {
				if ($parent->var === $child) {
					return 'assign';
				}
				if ($parent instanceof AssignRef && $parent->expr === $child) {
					return 'assignRefRhs';
				}

				return null;
			}
			if ($parent instanceof Foreach_) {
				if ($parent->keyVar === $child || ($parent->byRef && $parent->valueVar === $child)) {
					return 'foreachWrite';
				}

				return null;
			}
			if ($parent instanceof Catch_) {
				if ($parent->var === $child) {
					return 'catchVar';
				}

				return null;
			}

			$child = $parent;
		}

		return null;
	}

	private function listAssignment(): bool
	{
		for ($i = count($this->nodeStack) - 1; $i >= 0; $i--) {
			$parent = $this->nodeStack[$i];
			if ($parent instanceof Assign || $parent instanceof AssignRef) {
				return $parent->var instanceof Array_ || $parent->var instanceof List_;
			}
		}

		return false;
	}

	private function subtreeContainsName(Node $node): bool
	{
		if ($node instanceof Variable && $node->name === 'http_response_header') {
			return true;
		}

		foreach ($node->getSubNodeNames() as $subName) {
			$subNode = $node->{$subName};
			if ($subNode instanceof Node && $this->subtreeContainsName($subNode)) {
				return true;
			}
			if (!is_array($subNode)) {
				continue;
			}
			foreach ($subNode as $item) {
				if ($item instanceof Node && $this->subtreeContainsName($item)) {
					return true;
				}
			}
		}

		return false;
	}

	private function markAssigned(): void
	{
		$last = count($this->assignedStack) - 1;
		if ($last < 0) {
			return;
		}

		$this->assignedStack[$last] = true;
	}

	private function isAssigned(): bool
	{
		$last = count($this->assignedStack) - 1;

		return $last >= 0 && $this->assignedStack[$last];
	}

}
