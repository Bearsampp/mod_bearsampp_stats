<?php

/**
 * @package     Bearsampp.Module.Stats
 * @subpackage  mod_bearsampp_stats
 * @license     GNU General Public License version 3 or later
 * @link        https://github.com/Bearsampp/mod_bearsampp_stats
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * The Bearsampp Stats module service provider.
 *
 * @since  2026.10.09
 */
return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since   2026.10.09
     */
    public function register(Container $container)
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Bearsampp\\Module\\Stats'));
        $container->registerServiceProvider(new HelperFactory('\\Bearsampp\\Module\\Stats\\Site\\Helper'));

        $container->registerServiceProvider(new Module());
    }
};
