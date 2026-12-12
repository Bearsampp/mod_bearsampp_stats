<?php

/**
 * @package     Bearsampp.Module.Stats
 * @subpackage  mod_bearsampp_stats
 * @license     GNU General Public License version 3 or later
 * @link        https://github.com/Bearsampp/mod_bearsampp_stats
 */

namespace Bearsampp\Module\Stats\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispatcher class for mod_bearsampp_stats.
 *
 * @since  2026.10.09
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data.
     *
     * @return  array
     *
     * @since   2026.10.09
     */
    protected function getLayoutData(): array
    {
        $data   = parent::getLayoutData();
        $params = $data['params'];
        $helper = $this->getHelperFactory()->getHelper('StatsHelper');

        $gridCols = (int) $params->get('grid_columns', 5);

        if ($gridCols < 1 || $gridCols > 7) {
            $gridCols = 5;
        }

        $data['modules']   = $helper->getModules($params);
        $data['branch']    = trim((string) $params->get('branch', 'main'));
        $data['ttl']       = (int) $params->get('cache_ttl_minutes', 30);
        $data['showIcons'] = (int) $params->get('show_icons', 1);
        $data['iconClass'] = trim((string) $params->get('icon_class', 'fas fa-chart-bar'));
        $data['gridCols']  = $gridCols;

        return $data;
    }
}
