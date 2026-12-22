<?php

declare(strict_types=1);

final class PluginHealthGuardScanner
{
    private const SENSITIVE_EXTENSIONS = ['bak', 'conf', 'env', 'ini', 'log', 'old', 'orig', 'sql', 'sqlite', 'swp'];
    private string $root;
    private array $installed;

    public function __construct(string $root, array $installed = [])
    {
        $this->root = rtrim($root, DIRECTORY_SEPARATOR);
        $this->installed = $installed;
    }

    public function scan(): array
    {
        $started = microtime(true);
        $plugins = [];
        $findings = [];

        if (!is_dir($this->root) || !is_readable($this->root)) {
            $findings[] = $this->finding('critical', 'Plugin directory unavailable', 'The zc_plugins directory is missing or unreadable.');
        } else {
            $keys = $this->directories($this->root);
            foreach (array_unique(array_merge($keys, array_keys($this->installed))) as $id) {
                $key = (string)$id;
                if (!in_array($key, $keys, true)) {
                    $row = $this->installed[$key];
                    $missing = $this->finding('critical', 'Installed folder missing', $key, $key);
                    $plugins[] = ['key' => $key, 'status' => (int)$row['status'], 'installed_version' => $row['version'], 'versions' => [], 'findings' => [$missing]];
                    $findings[] = $missing;
                    continue;
                }
                $plugin = $this->scanPlugin($key);
                $plugins[] = $plugin;
                array_push($findings, ...$plugin['findings']);
            }
        }

        $runtime = $this->runtime();
        array_push($findings, ...$runtime['findings']);
        usort($findings, static function (array $a, array $b): int {
            $weight = ['critical' => 0, 'warning' => 1, 'info' => 2, 'good' => 3];
            return ($weight[$a['severity']] ?? 9) <=> ($weight[$b['severity']] ?? 9);
        });

        $summary = ['critical' => 0, 'warning' => 0, 'info' => 0, 'good' => 0];
        foreach ($findings as $finding) {
            ++$summary[$finding['severity']];
        }

        return [
            'generated_at' => gmdate('c'),
            'duration_ms' => round((microtime(true) - $started) * 1000, 2),
            'plugin_root' => 'zc_plugins',
            'summary' => $summary,
            'runtime' => $runtime['values'],
            'plugins' => $plugins,
            'findings' => $findings,
        ];
    }

    private function scanPlugin(string $key): array
    {
        $path = $this->root . DIRECTORY_SEPARATOR . $key;
        $versions = is_link($path) ? [] : $this->directories($path);
        usort($versions, static fn(string $a, string $b): int => version_compare(ltrim($b, 'vV'), ltrim($a, 'vV')));
        $findings = [];
        $installed = $this->installed[$key] ?? null;

        if (count($versions) > 1) {
            $findings[] = $this->finding(
                'warning',
                'Multiple versions retained',
                $key . ' contains ' . count($versions) . ' version directories. Keep rollback versions only as long as needed.',
                $key
            );
        }
        if (is_link($path)) {
            $findings[] = $this->finding('critical', 'Linked plugin folder', 'Skipped ' . $key, $key);
        } elseif ($versions === []) {
            $findings[] = $this->finding('warning', 'No version directory', $key . ' contains no version directories.', $key);
        }

        $versionReports = [];
        foreach ($versions as $version) {
            if (is_link($path . '/' . $version)) {
                $findings[] = $this->finding('critical', 'Linked version folder', 'Skipped ' . $version, $key, $version);
                continue;
            }
            $versionReport = $this->scanVersion($key, $version);
            $versionReports[] = $versionReport;
            array_push($findings, ...$versionReport['findings']);
        }

        if ($installed === null) {
            $findings[] = $this->finding('info', 'Not recorded as installed', $key . ' is present on disk but is not active in Plugin Manager.', $key);
        } elseif (!in_array((string)($installed['version'] ?? ''), $versions, true)
            && !in_array('v' . ltrim((string)($installed['version'] ?? ''), 'vV'), $versions, true)
        ) {
            $findings[] = $this->finding('critical', 'Active version missing', $key . ' is recorded as version ' . (string)($installed['version'] ?? 'unknown') . ', but that directory was not found.', $key);
        }

        return [
            'key' => $key,
            'installed_version' => $installed['version'] ?? null,
            'status' => isset($installed['status']) ? (int)$installed['status'] : null,
            'versions' => $versionReports,
            'findings' => $findings,
        ];
    }

    private function scanVersion(string $key, string $version): array
    {
        $base = $this->root . DIRECTORY_SEPARATOR . $key . DIRECTORY_SEPARATOR . $version;
        $manifest = $base . DIRECTORY_SEPARATOR . 'manifest.php';
        $findings = [];
        $fileCount = 0;
        $phpCount = 0;
        $staticCount = 0;
        $bytes = 0;

        if (is_link($manifest) || !is_file($manifest) || !is_readable($manifest)) {
            $findings[] = $this->finding('critical', 'Manifest missing', $key . '/' . $version . ' has no manifest.php.', $key, $version);
        } else {
            $source = (string)@file_get_contents($manifest);
            try {
                $tokens = $this->codeTokens($source, true);
            } catch (ParseError $error) {
                $tokens = [];
                $findings[] = $this->finding('critical', 'Invalid manifest syntax', 'Check manifest.php.', $key, $version);
            }
            $declared = '';
            foreach ($tokens as $i => $token) {
                if (trim($token, "'\"") === 'pluginVersion' && ($tokens[$i+1] ?? '') === '=>') {
                    $declared = trim($tokens[$i+2] ?? '', "'\"");
                    break;
                }
            }
            if ($declared === '') {
                $findings[] = $this->finding('warning', 'Manifest version unreadable', 'Check pluginVersion.', $key, $version);
            } elseif (version_compare(ltrim($version, 'vV'), ltrim($declared, 'vV'), '!=')) {
                $findings[] = $this->finding('critical', 'Manifest version mismatch', $key . '/' . $version . ' declares ' . $declared . '.', $key, $version);
            }
        }

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($base) + 1));
                if ($item->isLink()) {
                    $findings[] = $this->finding('critical', 'Symbolic link found', $key . '/' . $version . '/' . $relative . ' is a symbolic link.', $key, $version, $relative);
                    continue;
                }
                if ($item->isDir()) {
                    if (PHP_OS_FAMILY !== 'Windows' && ($item->getPerms() & 0002) !== 0) {
                        $findings[] = $this->finding('warning', 'World-writable directory', $key . '/' . $version . '/' . $relative . ' is world writable.', $key, $version, $relative);
                    }
                    continue;
                }
                ++$fileCount;
                $bytes += max(0, (int)$item->getSize());
                $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
                if ($extension === 'php') {
                    ++$phpCount;
                    if (PHP_OS_FAMILY !== 'Windows' && ($item->getPerms() & 0002) !== 0) {
                        $findings[] = $this->finding('critical', 'World-writable PHP file', $key . '/' . $version . '/' . $relative . ' is world writable.', $key, $version, $relative);
                    }
                    if ($this->needsGuardCheck($relative)) {
                        $head = (string)file_get_contents($item->getPathname(), false, null, 0, 65536);
                        if (!$this->hasDirectAccessProtection($head)) {
                            $findings[] = $this->finding('warning', 'PHP direct-access guard not detected', $key . '/' . $version . '/' . $relative . ' should be reviewed for direct web access.', $key, $version, $relative);
                        }
                    }
                } elseif (in_array($extension, ['css', 'gif', 'jpg', 'jpeg', 'js', 'png', 'svg', 'webp', 'woff', 'woff2'], true)) {
                    ++$staticCount;
                }
                if (in_array($extension, self::SENSITIVE_EXTENSIONS, true)) {
                    $findings[] = $this->finding('warning', 'Sensitive file type in package', $key . '/' . $version . '/' . $relative . ' may be exposed or unnecessary in production.', $key, $version, $relative);
                }
            }
        } catch (UnexpectedValueException $exception) {
            $findings[] = $this->finding('critical', 'Version directory unreadable', 'Cannot read this version.', $key, $version);
        }

        return [
            'version' => $version,
            'files' => $fileCount,
            'php_files' => $phpCount,
            'static_assets' => $staticCount,
            'bytes' => $bytes,
            'findings' => $findings,
        ];
    }

    private function runtime(): array
    {
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        $configuration = function_exists('opcache_get_configuration') ? @opcache_get_configuration() : false;
        $enabled = is_array($opcache) && !empty($opcache['opcache_enabled']);
        $findings = [];
        if (!$enabled) {
            $findings[] = $this->finding('warning', 'OPcache unavailable', 'OPcache is disabled, unavailable, or restricted for this PHP process.');
        } else {
            $findings[] = $this->finding('good', 'OPcache active', 'PHP bytecode caching is active.');
            $memory = $opcache['memory_usage'] ?? [];
            $used = (int)($memory['used_memory'] ?? 0);
            $free = (int)($memory['free_memory'] ?? 0);
            if ($used + $free > 0 && ($free / ($used + $free)) < 0.10) {
                $findings[] = $this->finding('warning', 'OPcache memory low', 'Less than 10 percent of OPcache memory is free.');
            }
            $stats = $opcache['opcache_statistics'] ?? [];
            if (!empty($stats['oom_restarts']) || !empty($stats['hash_restarts'])) {
                $findings[] = $this->finding('warning', 'OPcache restarts detected', 'OPcache reports memory or hash-table restarts.');
            }
        }

        $realpathSize = $this->iniBytes((string)ini_get('realpath_cache_size'));
        if ($realpathSize > 0 && $realpathSize < 4 * 1024 * 1024) {
            $findings[] = $this->finding('info', 'Small realpath cache', 'The realpath cache is below 4 MB. A host can review this on shops with many PHP files.');
        }

        return [
            'values' => [
                'php_version' => PHP_VERSION,
                'zen_cart_version' => defined('PROJECT_VERSION_MAJOR') ? PROJECT_VERSION_MAJOR . '.' . (defined('PROJECT_VERSION_MINOR') ? PROJECT_VERSION_MINOR : '') : 'unknown',
                'memory_limit' => (string)ini_get('memory_limit'),
                'realpath_cache_size' => (string)ini_get('realpath_cache_size'),
                'realpath_cache_ttl' => (string)ini_get('realpath_cache_ttl'),
                'opcache_enabled' => $enabled,
                'opcache_validate_timestamps' => is_array($configuration) ? ($configuration['directives']['opcache.validate_timestamps'] ?? null) : null,
                'opcache_memory' => is_array($opcache) ? ($opcache['memory_usage'] ?? null) : null,
                'opcache_statistics' => is_array($opcache) ? ($opcache['opcache_statistics'] ?? null) : null,
            ],
            'findings' => $findings,
        ];
    }

    private function directories(string $path): array
    {
        $directories = [];
        $items = @scandir($path);
        if (!is_array($items)) {
            return [];
        }
        foreach ($items as $item) {
            if ($item !== '.' && $item !== '..' && $item !== '' && $item[0] !== '.' && (is_link($path . DIRECTORY_SEPARATOR . $item) || is_dir($path . DIRECTORY_SEPARATOR . $item))) {
                $directories[] = $item;
            }
        }
        natcasesort($directories);
        return array_values($directories);
    }

    private function needsGuardCheck(string $relative): bool
    {
        $relative = strtolower(str_replace('\\', '/', $relative));
        return strpos($relative, 'catalog/') === 0
            && !preg_match('~/(vendor|includes/(languages|templates))/~', $relative);
    }

    private function codeTokens(string $php, bool $parse): array
    {
        $result = [];
        foreach (token_get_all($php, $parse ? TOKEN_PARSE : 0) as $part) {
            if (is_array($part)) {
                if (in_array($part[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                $part = $part[1];
            }
            $result[] = $part;
        }
        return $result;
    }

    private function hasDirectAccessProtection(string $head): bool
    {
        $parts = $this->codeTokens($head, false);
        $loading = false;
        foreach ($parts as $i => $part) {
            $word = strtolower($part);
            if ($word === 'defined' && ($parts[$i+1] ?? '') === '('
                && trim($parts[$i+2] ?? '', "'\"") === 'IS_ADMIN_FLAG') {
                return true;
            }
            if (in_array($word, ['include', 'require', 'include_once', 'require_once'], true)) {
                $loading = true;
            } elseif ($part === ';') {
                $loading = false;
            } elseif ($loading && basename(trim($part, "'\"")) === 'application_top.php') {
                return true;
            }
        }
        return false;
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }
        $number = (float)$value;
        $units = ['k' => 1, 'm' => 2, 'g' => 3];
        return (int)($number * (1024 ** ($units[strtolower(substr($value, -1))] ?? 0)));
    }

    private function finding(string $severity, string $title, string $detail, ?string $plugin = null, ?string $version = null, ?string $file = null): array
    {
        return array_filter([
            'severity' => $severity,
            'title' => $title,
            'detail' => $detail,
            'plugin' => $plugin,
            'version' => $version,
            'file' => $file,
        ], static fn($value): bool => $value !== null);
    }
}
