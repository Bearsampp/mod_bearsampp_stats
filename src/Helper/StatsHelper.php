<?php

/**
 * @package     Bearsampp.Module.Stats
 * @subpackage  mod_bearsampp_stats
 * @license     GNU General Public License version 3 or later
 * @link        https://github.com/Bearsampp/mod_bearsampp_stats
 */

namespace Bearsampp\Module\Stats\Site\Helper;

use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_bearsampp_stats.
 *
 * @since  2026.10.09
 */
class StatsHelper
{
    /**
     * Get list of modules to display
     *
     * @param   Registry  $params  The module parameters.
     *
     * @return  array
     *
     * @since   2026.10.09
     */
    public function getModules(Registry $params): array
    {
        $listRaw     = trim((string) $params->get('modules_list', ''));
        $branch      = trim((string) $params->get('branch', 'main'));
        $ttl         = (int) $params->get('cache_ttl_minutes', 30);
        $statsFolder = trim((string) $params->get('stats_folder', 'stats'));
        $owner       = $this->getOwner($params);

        // Sanitize folder name (single folder segment, no path traversal)
        $statsFolder = preg_replace('#[^a-zA-Z0-9._-]#', '', $statsFolder ?: 'stats');
        $statsFolder = $statsFolder !== '' ? $statsFolder : 'stats';

        if ($listRaw === '') {
            return [];
        }

        // Split by comma, newline, semicolon, space
        $items = preg_split('/[\r\n,;\s]+/', $listRaw);
        $items = array_filter(array_map(function ($v) {
            return trim($v);
        }, $items));
        $items = array_values(array_unique($items));

        $result = [];

        foreach ($items as $slug) {
            // Use the slug exactly as provided (no auto-prefixing).
            // The list entry is treated as the actual repository name.
            $slugNorm = $slug;

            // Display name: remove "module-" and title-case
            $nameBase = str_replace('module-', '', $slugNorm);
            $display  = ucwords(str_replace(['-', '_'], ' ', $nameBase));

            // Raw dashboard.md URL (raw.githubusercontent.com)
            $rawUrl = sprintf(
                'https://raw.githubusercontent.com/%s/%s/%s/%s/dashboard.md',
                rawurlencode($owner),
                rawurlencode($slugNorm),
                $branch,
                rawurlencode($statsFolder)
            );

            // Fallback display name mapping (keeps common names nice)
            $map = [
                'apache'       => 'Apache',
                'bruno'        => 'Bruno',
                'composer'     => 'Composer',
                'ghostscript'  => 'Ghostscript',
                'git'          => 'Git',
                'mailpit'      => 'Mailpit',
                'mariadb'      => 'MariaDB',
                'memcached'    => 'Memcached',
                'mysql'        => 'MySQL',
                'ngrok'        => 'ngrok',
                'nodejs'       => 'Node.js',
                'perl'         => 'Perl',
                'php'          => 'PHP',
                'phpmyadmin'   => 'phpMyAdmin',
                'phppgadmin'   => 'phpPgAdmin',
                'postgresql'   => 'PostgreSQL',
                'powershell'   => 'PowerShell',
                'python'       => 'Python',
                'ruby'         => 'Ruby',
                'xlight'       => 'Xlight',
            ];

            if (isset($map[$nameBase])) {
                $display = $map[$nameBase];
            }

            $result[] = [
                'slug'      => $slugNorm,
                'nameBase'  => $nameBase,
                'display'   => $display,
                'rawUrl'    => $rawUrl,
                'branch'    => $branch,
                'ttl'       => $ttl,
            ];
        }

        return $result;
    }

    /**
     * Resolve the GitHub organisation/user that owns the repositories.
     * Accepts "https://github.com/Bearsampp", "github.com/Bearsampp", "Bearsampp" or
     * "Bearsampp/mod_bearsampp_stats" (only the first path segment is used).
     *
     * @param   Registry  $params  The module parameters.
     *
     * @return  string
     *
     * @since   2026.10.09
     */
    public function getOwner(Registry $params): string
    {
        $owner = trim((string) $params->get('repo_owner'));
        $owner = preg_replace('#^(?:https?://)?(?:www\.)?github\.com/#i', '', $owner);
        $owner = explode('/', trim($owner, '/ '))[0];

        return $owner !== '' ? $owner : 'Bearsampp';
    }
}
