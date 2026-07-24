<?php
declare(strict_types=1);

namespace Karasuno\ProjectManager\Infrastructure\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class FluentCrmIntegration
 *
 * Integrates Karasuno with FluentCRM to trigger task creations within automation funnels.
 *
 * @package Karasuno\ProjectManager\Infrastructure\Integrations
 */
class FluentCrmIntegration {
	/**
	 * Register actions.
	 *
	 * @return void
	 */
	public function register(): void {
		// Check if FluentCRM is active.
		if ( ! defined( 'FLUENTCRM' ) ) {
			return;
		}

		add_filter( 'fluentcrm_funnel_actions', [ $this, 'registerFunnelActions' ] );
	}

	/**
	 * Filter callback to register funnel actions.
	 *
	 * @param array $actions Funnel actions.
	 * @return array
	 */
	public function registerFunnelActions( array $actions ): array {
		// Lazy load to prevent class loading error before dependencies boot.
		require_once __DIR__ . '/FluentCrmFunnelAction.php';

		$actions[] = new FluentCrmFunnelAction();
		return $actions;
	}
}
