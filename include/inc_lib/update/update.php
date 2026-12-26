<?php
/**
 * phpwcms — self-update engine
 **/

if (!defined('PHPWCMS_INCLUDE_CHECK')) {
    die('You are not allowed to access this file directly.');
}

require_once __DIR__ . '/update.api.php';
require_once __DIR__ . '/update.backup.php';

class phpwcms_update
{
    // setup/ is applied by the standalone upgrader or a full release, not by
    // the backend updater: it holds setup.conf.inc.php with local credentials
    // and the running upgrade script must not replace itself mid-run.
    public const SKIP_PATHS = ['include/config/', 'include/vendor-mpdf/', 'filearchive/', 'content/', 'upload/', 'setup/'];
    public const SKIP_FILES = ['.htaccess', 'robots.txt', '.update-manifest', '.update-manifest.sig'];
    public const MANIFEST_PUBLIC_KEY = ''; // Base64-encoded Ed25519 public key for detached .update-manifest.sig verification
    public const MAINTENANCE_FLAG = 'update/maintenance.flag';
    public const STALE_FLAG_SECONDS = 900; // 15 min
    public const MIN_FREE_DISK_BYTES = 10 * 1024 * 1024; // rough preflight floor
    public const MIN_SUPPORTED_VERSION = '2.0.0';

    private string $logFile;
    private string $workDir;
    private int $userId;
    private int $updateId = 0;
    private string $backupDir = '';
    private string $zipPath = '';
    private string $manifestPublicKey = '';

    /**
     * @param int    $userId            id of the admin triggering the update
     * @param string $zipPath           optional local release zip. When non-empty, run()
     *                                  skips the GitHub fetch/download and applies this zip
     *                                  directly (used by the e2e harness / offline installs).
     *                                  Default behavior is unchanged.
     * @param string $manifestPublicKey optional base64 Ed25519 public key overriding
     *                                  MANIFEST_PUBLIC_KEY (used by tests / custom deployments).
     */
    public function __construct(int $userId, string $zipPath = '', string $manifestPublicKey = '')
    {
        $this->userId = $userId;
        $this->zipPath = $zipPath;
        $this->manifestPublicKey = $manifestPublicKey !== '' ? trim($manifestPublicKey) : self::resolveManifestPublicKey();
        $this->workDir = PHPWCMS_TEMP . 'update/';
        $this->logFile = $this->workDir . 'update.log';
        if (!is_dir($this->workDir)) {
            @mkdir($this->workDir, 0775, true);
        }
    }

    public static function isSkipped(string $rel): bool
    {
        if (in_array($rel, self::SKIP_FILES, true)) {
            return true;
        }
        foreach (self::SKIP_PATHS as $path) {
            if (str_starts_with($rel, $path)) {
                return true;
            }
        }
        return false;
    }

    public static function isNewer(string $version): bool
    {
        return version_compare($version, self::MIN_SUPPORTED_VERSION, '>')
            && version_compare($version, PHPWCMS_VERSION, '>');
    }

    public function check(): array|false
    {
        $release = phpwcms_update_fetch_latest_release();
        if ($release === false) {
            return false;
        }
        $release['newer'] = self::isNewer($release['version']);
        return $release;
    }

    /** Full update run. Returns result array. */
    public function run(string $expectedTag): array
    {
        $result = ['success' => false, 'error' => '', 'files' => 0, 'backup' => '', 'log' => []];
        $stageDir = '';
        $lock = $this->lock();                       // flock on workDir/update.lock
        if (!$lock) {
            return array_merge($result, ['error' => 'Update already running (lock held).']);
        }
        try {
            // P0 preflight: ZipArchive, backup dir writable + .htaccess, disk space, min installed version
            if (!class_exists('ZipArchive')) {
                throw new RuntimeException('PHP zip extension missing.');
            }
            $installedBase = preg_replace('/[-+].*$/', '', PHPWCMS_VERSION);
            if (version_compare($installedBase, self::MIN_SUPPORTED_VERSION, '<')) {
                throw new RuntimeException('Automatic update is only supported for phpwcms version > ' . self::MIN_SUPPORTED_VERSION . '.');
            }
            $this->initBackupDir();                  // <storage>/backup/<run>/ + .htaccess + files/ subdir; throws on failure
            $free = @disk_free_space($this->backupDir);
            if ($free !== false && $free < self::MIN_FREE_DISK_BYTES) {
                throw new RuntimeException('Not enough free disk space for update.');
            }
            // P1 DB backup FIRST — throws on failure, aborts before download
            if (!phpwcms_update_db_dump($this->backupDir . 'database.sql.gz')) {
                throw new RuntimeException('DB backup failed — update aborted.');
            }
            $this->log('DB backup written to ' . $this->backupDir . 'database.sql.gz');
            // P2 check release, tag must match $expectedTag (TOCTOU guard), must be newer
            if ($this->zipPath !== '') {
                // Local-zip seam: derive a synthetic release from the zip's staged revision.php.
                $release = $this->releaseFromZip($this->zipPath);
                if ($release === false) {
                    throw new RuntimeException('Could not read release from local zip.');
                }
                $zipPath = $this->zipPath;
            } else {
                $release = $this->check();
                if ($release === false) {
                    throw new RuntimeException('Could not fetch release info.');
                }
                $zipPath = $this->workDir . 'phpwcms-' . $release['tag'] . '.zip';
                if (!phpwcms_update_download_asset($release['zip'], $zipPath)) {
                    throw new RuntimeException('Download failed.');
                }
            }
            if (version_compare($release['version'], self::MIN_SUPPORTED_VERSION, '<=')) {
                throw new RuntimeException('Automatic update is only supported for phpwcms version > ' . self::MIN_SUPPORTED_VERSION . '.');
            }
            if ($release['tag'] !== $expectedTag) {
                throw new RuntimeException('Release tag changed during update.');
            }
            if (!$release['newer']) {
                throw new RuntimeException('Installed version is not older than release.');
            }
            $this->ensureUpdateLogTable();                // table may not exist yet on pre-r559 installs (r559 runs later, at P9)
            $this->insertLogRow($release);           // insert phpwcms_update_log row status running
            // P4 verify: open zip, read .update-manifest + staged revision.php version == $release['version']
            $manifest = $this->verifyZip($zipPath, $release);   // throws; returns [file => sha256]
            // P5 extract to workDir/stage/ with sha256 check per file
            $stageDir = $this->extract($zipPath, $manifest);    // throws; returns workDir/stage/
            // P6 compute plan: added/modified/deleted vs old manifest (docroot .update-manifest, may be absent)
            $plan = $this->buildPlan($manifest, $stageDir);     // ['added'=>[], 'modified'=>[], 'deleted'=>[]]
            // P7 file backup of modified+deleted (before any overwrite)
            $backupTargets = array_merge($plan['modified'], $plan['deleted']);
            if (!phpwcms_update_backup_files($backupTargets, $this->backupDir . 'files/')) {
                throw new RuntimeException('File backup failed — update aborted.');
            }
            // P8 maintenance ON, apply, maintenance OFF
            $this->setMaintenance(true);
            try {
                $this->apply($plan, $stageDir, $manifest);      // copy added+modified, delete deletions, write new manifest
                $this->setMaintenance(false);
            } catch (Throwable $e) {
                // Keep maintenance flag active on apply failure so broken state is not exposed
                throw $e;
            }
            phpwcms_update_change_report($this->backupDir, $plan['added'], $plan['modified'], $plan['deleted']);
            // P9 inline revision run + success row
            $revisionOk = phpwcms_revision_check($this->targetRevision());
            $revError = $revisionOk ? '' : ($GLOBALS['phpwcms']['revision_error'] ?? 'Database revision migration failed');
            $this->finishLogRow($revisionOk ? 'success' : 'failed', count($plan['added']) + count($plan['modified']) + count($plan['deleted']), $revError);
            return array_merge($result, [
                'success' => $revisionOk,
                'error' => $revisionOk ? '' : 'Files updated but DB revision failed — check revision_error log.',
                'files' => count($plan['added']) + count($plan['modified']) + count($plan['deleted']),
                'backup' => $this->backupDir,
                'log' => $this->logTail(),
            ]);
        } catch (Throwable $e) {
            $this->log('FAILED: ' . $e->getMessage());
            if ($this->updateId) {
                $this->finishLogRow('failed', 0, $e->getMessage());
            }
            return array_merge($result, ['error' => $e->getMessage(), 'log' => $this->logTail()]);
        } finally {
            if ($stageDir !== '') {
                $this->rrmdir($stageDir);
            }
            $this->unlock($lock);
        }
    }

    /** Restore files from the backup of a given update run. */
    public function rollback(int $updateId): array
    {
        $result = ['success' => false, 'error' => ''];
        $lock = $this->lock();                       // flock on workDir/update.lock
        if (!$lock) {
            return array_merge($result, ['error' => 'Update already running (lock held).']);
        }
        try {
            $row = _dbQuery('SELECT * FROM ' . DB_PREPEND . 'update_log WHERE update_id = ' . (int)$updateId);
            if (!$row || !isset($row[0])) {
                return array_merge($result, ['error' => 'Update run not found.']);
            }
            $row = $row[0];
            $backupDir = (string)($row['update_backup'] ?? '');
            $backupRoot = realpath(PHPWCMS_STORAGE_ROOT . 'backup');
            $realBackupDir = $backupDir !== '' ? realpath($backupDir) : false;
            if (
                $backupRoot === false ||
                $realBackupDir === false ||
                !str_starts_with($realBackupDir, $backupRoot . DIRECTORY_SEPARATOR) ||
                !is_dir($realBackupDir . '/files/')
            ) {
                return array_merge($result, ['error' => 'No valid file backup available for this run.']);
            }
            $mirror = $realBackupDir . '/files/';
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($mirror, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                if ($item->isLink() || !$item->isFile()) {
                    continue;
                }
                $rel = substr($item->getPathname(), strlen($mirror));
                $target = PHPWCMS_ROOT . '/' . $rel;
                $dir = dirname($target);
                if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                    return array_merge($result, ['error' => 'Could not create restore dir ' . $dir]);
                }
                if (!@copy($item->getPathname(), $target)) {
                    return array_merge($result, ['error' => 'Failed restoring ' . $rel]);
                }
            }
            $currentStatus = (string)($row['update_status'] ?? '');
            if ($currentStatus !== 'rolled_back') {
                $res = _dbQuery(
                    'UPDATE ' . DB_PREPEND . 'update_log SET update_status = \'rolled_back\' WHERE update_id = ' . (int)$updateId,
                    'UPDATE'
                );
                if (empty($res['AFFECTED_ROWS'])) {
                    return array_merge($result, ['error' => 'Could not mark run as rolled back.']);
                }
            }
            // Files are back to the old version; drop the new manifest so the next
            // update treats the install as manifest-less (no spurious deletions).
            @unlink(PHPWCMS_ROOT . '/.update-manifest');
            return array_merge($result, ['success' => true]);
        } finally {
            $this->unlock($lock);
        }
    }

    public function clearMaintenance(): void
    {
        @unlink(PHPWCMS_TEMP . self::MAINTENANCE_FLAG);
    }

    public static function maintenanceActive(): bool
    {
        $flag = PHPWCMS_TEMP . self::MAINTENANCE_FLAG;
        if (!is_file($flag)) {
            return false;
        }
        if (time() - (int)filemtime($flag) > self::STALE_FLAG_SECONDS) {
            return false; // stale — frontend serves normally
        }
        return true;
    }

    // --- private helpers ---

    private function lock()
    {
        $lockFile = $this->workDir . 'update.lock';
        $handle = @fopen($lockFile, 'c');
        if ($handle === false) {
            return false;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }
        return $handle;
    }

    private function unlock($lock): void
    {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function log(string $message): void
    {
        @file_put_contents($this->logFile, date('Y-m-d H:i:s') . ' ' . $message . LF, FILE_APPEND);
    }

    /** Last ~40 lines of the run log, newest last. Empty array if no log yet. */
    private function logTail(): array
    {
        if (!is_file($this->logFile)) {
            return [];
        }
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return [];
        }
        return array_slice($lines, -40);
    }

    private function initBackupDir(): void
    {
        $this->backupDir = PHPWCMS_STORAGE_ROOT . 'backup/' . date('Y-m-d-His') . '-' . bin2hex(random_bytes(3)) . '/';
        if (!is_dir($this->backupDir) && !@mkdir($this->backupDir, 0700, true) && !is_dir($this->backupDir)) {
            throw new RuntimeException('Could not create backup dir ' . $this->backupDir);
        }
        if (!is_writable($this->backupDir)) {
            throw new RuntimeException('Backup dir not writable: ' . $this->backupDir);
        }
        $htaccess = $this->backupDir . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
            @chmod($htaccess, 0600);
        }
        if (!is_file($htaccess) || !is_writable($htaccess)) {
            throw new RuntimeException('Could not secure backup dir with .htaccess.');
        }
        $filesDir = $this->backupDir . 'files/';
        if (!is_dir($filesDir) && !@mkdir($filesDir, 0700, true) && !is_dir($filesDir)) {
            throw new RuntimeException('Could not create backup files dir.');
        }
    }

    /**
     * Make sure phpwcms_update_log exists before the first log INSERT.
     * On installs older than r559 the table is only created by the revision
     * chain (P9) — which runs after insertLogRow() — so bootstrap it here
     * with the same DDL r559 uses, or the updater deadlocks on itself.
     */
    private function ensureUpdateLogTable(): void
    {
        if (_dbTableExists('update_log')) {
            return;
        }
        $create = 'CREATE TABLE IF NOT EXISTS `' . DB_PREPEND . "update_log` (
            `update_id` INT NOT NULL AUTO_INCREMENT,
            `update_from` VARCHAR(32) NOT NULL DEFAULT '',
            `update_to` VARCHAR(32) NOT NULL DEFAULT '',
            `update_tag` VARCHAR(64) NOT NULL DEFAULT '',
            `update_status` ENUM('running','success','failed','rolled_back') NOT NULL DEFAULT 'running',
            `update_error` TEXT NULL,
            `update_backup` VARCHAR(255) NOT NULL DEFAULT '',
            `update_files` INT NOT NULL DEFAULT 0,
            `update_tstamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_user` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`update_id`)
        ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        if (!_dbQuery($create, 'CREATE')) {
            throw new RuntimeException('Could not create update log table.');
        }
    }

    private function insertLogRow(array $release): void
    {
        $table = DB_PREPEND . 'update_log';
        $sql = 'INSERT INTO ' . $table . ' (update_from, update_to, update_tag, update_status, update_backup, update_files, update_user) VALUES ('
            . _dbEscape(PHPWCMS_VERSION) . ', '
            . _dbEscape($release['version']) . ', '
            . _dbEscape($release['tag']) . ', '
            . '\'running\', '
            . _dbEscape($this->backupDir) . ', '
            . '0, '
            . (int)$this->userId . ')';
        $res = _dbQuery($sql, 'INSERT');
        $this->updateId = (int)($res['INSERT_ID'] ?? 0);
        if ($this->updateId <= 0) {
            throw new RuntimeException('Could not create update log row.');
        }
    }

    private function finishLogRow(string $status, int $files, string $error = ''): void
    {
        $table = DB_PREPEND . 'update_log';
        $sql = 'UPDATE ' . $table . ' SET update_status = ' . _dbEscape($status) . ', update_files = ' . (int)$files
            . ', update_error = ' . ($error === '' ? 'NULL' : _dbEscape($error))
            . ' WHERE update_id = ' . (int)$this->updateId;
        $res = _dbQuery($sql, 'UPDATE');
        if (empty($res['AFFECTED_ROWS'])) {
            $this->log('Log row ' . $this->updateId . ' not updated to ' . $status);
        }
    }

    /**
     * Build a synthetic release array from a local release zip (seam for
     * offline installs / the e2e harness). Version is read from the zip's
     * staged revision.php. Returns false if the zip is unreadable.
     */
    private function releaseFromZip(string $zipPath): array|false
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return false;
        }
        $revisionSource = $zip->getFromName('include/inc_lib/revision/revision.php');
        $zip->close();
        if ($revisionSource === false || !preg_match('/(?:const|define\s*\(\s*[\'"])\s*PHPWCMS_VERSION[\'"]?\s*[=,]\s*[\'"]([^\'"]+)[\'"]/i', $revisionSource, $m)) {
            return false;
        }
        $version = $m[1];
        return [
            'tag' => 'v' . $version,
            'version' => $version,
            'name' => 'Local release',
            'notes' => '',
            'zip' => $zipPath,
            'date' => '',
            'newer' => self::isNewer($version),
        ];
    }

    private function verifyZip(string $zipPath, array $release): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Could not open release zip.');
        }
        $manifestContent = $zip->getFromName('.update-manifest');
        if ($manifestContent === false) {
            $zip->close();
            throw new RuntimeException('Release zip missing .update-manifest.');
        }
        if ($this->manifestPublicKey !== '') {
            $signature = $zip->getFromName('.update-manifest.sig');
            if ($signature === false || !self::verifyManifestSignature($manifestContent, $signature, $this->manifestPublicKey)) {
                $zip->close();
                throw new RuntimeException('Release manifest signature verification failed.');
            }
        }
        $manifest = self::parseManifest($manifestContent);
        if ($manifest === []) {
            $zip->close();
            throw new RuntimeException('Release manifest is empty.');
        }
        $revisionSource = $zip->getFromName('include/inc_lib/revision/revision.php');
        $zip->close();
        if ($revisionSource === false || !preg_match('/(?:const|define\s*\(\s*[\'"])\s*PHPWCMS_VERSION[\'"]?\s*[=,]\s*[\'"]([^\'"]+)[\'"]/i', $revisionSource, $m)) {
            throw new RuntimeException('Release zip missing revision version.');
        }
        if ($m[1] !== $release['version']) {
            throw new RuntimeException('Release version mismatch: zip has ' . $m[1] . ', release says ' . $release['version'] . '.');
        }
        return $manifest;
    }

    /**
     * Resolve the Ed25519 public key for manifest signature verification.
     * Same precedence as the standalone setup upgrader: setup config ($conf),
     * then runtime configuration ($phpwcms), then MANIFEST_PUBLIC_KEY.
     */
    public static function resolveManifestPublicKey(?array $conf = null): string
    {
        $conf = $conf ?? ($GLOBALS['conf'] ?? []);
        $candidates = [
            $conf['update_manifest_public_key'] ?? null,
            $GLOBALS['phpwcms']['update_manifest_public_key'] ?? null,
            self::MANIFEST_PUBLIC_KEY,
        ];
        foreach ($candidates as $candidate) {
            $candidate = trim((string)$candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Verify a detached Ed25519 signature (base64) over raw .update-manifest bytes.
     */
    public static function verifyManifestSignature(string $manifestContent, ?string $signatureB64, ?string $publicKeyB64 = null): bool
    {
        $keyB64 = trim((string)($publicKeyB64 ?? self::MANIFEST_PUBLIC_KEY));
        if ($keyB64 === '' || $signatureB64 === null || trim($signatureB64) === '') {
            return false;
        }
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            return false;
        }
        $publicKey = base64_decode($keyB64, true);
        $signature = base64_decode(trim($signatureB64), true);
        if ($publicKey === false || $signature === false) {
            return false;
        }
        if (strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        return sodium_crypto_sign_verify_detached($signature, $manifestContent, $publicKey);
    }

    private function extract(string $zipPath, array $manifest): string
    {
        $stageDir = $this->workDir . 'stage/';
        if (is_dir($stageDir)) {
            $this->rrmdir($stageDir);
        }
        if (!@mkdir($stageDir, 0700, true) && !is_dir($stageDir)) {
            throw new RuntimeException('Could not create staging dir.');
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Could not open release zip for extraction.');
        }
        $realStage = realpath($stageDir);
        if ($realStage === false) {
            $zip->close();
            throw new RuntimeException('Could not resolve staging dir.');
        }
        foreach ($manifest as $rel => $hash) {
            if (
                str_contains($rel, "\0") ||
                str_contains($rel, '\\') ||
                str_starts_with($rel, '/') ||
                preg_match('/^[a-zA-Z]:/', $rel) ||
                in_array('..', explode('/', $rel), true)
            ) {
                $zip->close();
                throw new RuntimeException('Invalid path in manifest: ' . $rel);
            }
            $idx = $zip->locateName($rel);
            if ($idx === false) {
                $zip->close();
                throw new RuntimeException('Release zip missing manifest file: ' . $rel);
            }
            $opsys = 0;
            $ext_attr = 0;
            if ($zip->getExternalAttributesIndex($idx, $opsys, $ext_attr) && $opsys === ZipArchive::OPSYS_UNIX && (($ext_attr >> 16) & 0170000) === 0120000) {
                $zip->close();
                throw new RuntimeException('Release zip contains symlink: ' . $rel);
            }
            $content = $zip->getFromIndex($idx);
            if ($content === false) {
                $zip->close();
                throw new RuntimeException('Failed reading zip entry: ' . $rel);
            }
            $staged = $realStage . '/' . $rel;
            $stagedDir = dirname($staged);
            if (!is_dir($stagedDir) && !@mkdir($stagedDir, 0700, true) && !is_dir($stagedDir)) {
                $zip->close();
                throw new RuntimeException('Could not create staging subdir for: ' . $rel);
            }
            $realStagedDir = realpath($stagedDir);
            if ($realStagedDir === false || ($realStagedDir !== $realStage && !str_starts_with($realStagedDir, $realStage . DIRECTORY_SEPARATOR))) {
                $zip->close();
                throw new RuntimeException('Staging path escape rejected: ' . $rel);
            }
            $finalPath = $realStagedDir . '/' . basename($staged);
            if (@file_put_contents($finalPath, $content) === false) {
                $zip->close();
                throw new RuntimeException('Failed writing staged file: ' . $rel);
            }
            if (hash_file('sha256', $finalPath) !== $hash) {
                $zip->close();
                throw new RuntimeException('Checksum mismatch for ' . $rel);
            }
        }
        $zip->close();
        return $stageDir;
    }

    private function buildPlan(array $manifest, string $stageDir): array
    {
        $plan = ['added' => [], 'modified' => [], 'deleted' => [], 'migrate' => []];
        $oldManifest = [];
        $oldManifestPath = PHPWCMS_ROOT . '/.update-manifest';
        if (is_file($oldManifestPath)) {
            $oldManifest = self::parseManifest((string)file_get_contents($oldManifestPath));
        }
        foreach ($manifest as $rel => $hash) {
            if (self::isSkipped($rel)) {
                continue;
            }
            $target = PHPWCMS_ROOT . '/' . $rel;
            if (!is_file($target)) {
                $plan['added'][] = $rel;
            } elseif (hash_file('sha256', $target) !== $hash) {
                $plan['modified'][] = $rel;
            }
        }
        foreach ($oldManifest as $rel => $hash) {
            if (!array_key_exists($rel, $manifest) && !self::isSkipped($rel)) {
                $plan['deleted'][] = $rel;
            }
        }
        if (array_key_exists('template/startup.php', $manifest) && !array_key_exists('template/inc_default/startup.php', $manifest)) {
            $legacyStartup = 'template/inc_default/startup.php';
            if (is_file(PHPWCMS_ROOT . '/' . $legacyStartup) && !self::isSkipped($legacyStartup) && !in_array($legacyStartup, $plan['deleted'], true)) {
                $plan['deleted'][] = $legacyStartup;
            }
        }

        // Preserve customized old template/inc_default/*.tmpl files before the
        // legacy templates move into template/sets/legacy/tmpl/.
        foreach (glob(PHPWCMS_ROOT . '/template/inc_default/*.tmpl') ?: [] as $legacyFile) {
            $base = basename($legacyFile);
            $rel = 'template/inc_default/' . $base;
            if (array_key_exists($rel, $manifest) || self::isSkipped($rel)) {
                continue;
            }
            $oldHash = $oldManifest[$rel] ?? null;
            $currentHash = hash_file('sha256', $legacyFile);
            if ($currentHash === false) {
                continue;
            }
            if ($oldHash === null) {
                $shippedLegacy = rtrim($stageDir, '/\\') . '/template/sets/legacy/tmpl/' . $base;
                if (is_file($shippedLegacy) && hash_file('sha256', $shippedLegacy) === $currentHash) {
                    if (!in_array($rel, $plan['deleted'], true)) {
                        $plan['deleted'][] = $rel;
                    }
                    continue;
                }
            }
            if ($oldHash === null || $currentHash !== $oldHash) {
                $targetRel = 'template/sets/legacy/custom/tmpl/' . $base;
                $targetFile = PHPWCMS_ROOT . '/' . $targetRel;
                if (is_file($targetFile) && hash_file('sha256', $targetFile) !== $currentHash) {
                    $plan['deleted'] = array_values(array_diff($plan['deleted'], [$rel]));
                    continue;
                }
                if (!in_array($rel, $plan['deleted'], true)) {
                    $plan['deleted'][] = $rel;
                }
                $plan['migrate'][$rel] = $targetRel;
            }
        }

        return $plan;
    }

    private function apply(array $plan, string $stageDir, array $manifest): void
    {
        $keepSources = [];
        foreach ($plan['migrate'] ?? [] as $sourceRel => $targetRel) {
            $source = PHPWCMS_ROOT . '/' . $sourceRel;
            $target = PHPWCMS_ROOT . '/' . $targetRel;
            if (!is_file($source)) {
                continue;
            }
            if (is_file($target) && hash_file('sha256', $target) !== hash_file('sha256', $source)) {
                $keepSources[$sourceRel] = true;
                continue;
            }
            $targetDir = dirname($target);
            if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
                throw new RuntimeException('Failed writing ' . $targetRel);
            }
            if (!is_file($target) && !@copy($source, $target)) {
                throw new RuntimeException('Failed writing ' . $targetRel);
            }
        }

        foreach (array_merge($plan['added'], $plan['modified']) as $rel) {
            $target = PHPWCMS_ROOT . '/' . $rel;
            $dir = dirname($target);
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException('Failed writing ' . $rel);
            }
            if (!@copy($stageDir . $rel, $target)) {
                throw new RuntimeException('Failed writing ' . $rel);
            }
        }
        foreach ($plan['deleted'] as $rel) {
            if (isset($keepSources[$rel])) {
                continue;
            }
            $target = PHPWCMS_ROOT . '/' . $rel;
            if (is_file($target)) {
                @unlink($target);
            }
        }
        $legacyDir = PHPWCMS_ROOT . '/template/inc_default';
        if (is_dir($legacyDir)) {
            $entries = array_values(array_diff(scandir($legacyDir) ?: [], ['.', '..']));
            if ($entries === [] || $entries === ['.htaccess']) {
                @unlink($legacyDir . '/.htaccess');
                @rmdir($legacyDir);
            }
        }
        $lines = [];
        foreach ($manifest as $rel => $hash) {
            $lines[] = $hash . '  ' . $rel;
        }
        @file_put_contents(PHPWCMS_ROOT . '/.update-manifest', implode(LF, $lines) . LF);
    }

    private function setMaintenance(bool $on): void
    {
        $flag = PHPWCMS_TEMP . self::MAINTENANCE_FLAG;
        if ($on) {
            @touch($flag);
        } else {
            @unlink($flag);
        }
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    private static function parseManifest(string $content): array
    {
        $manifest = [];
        foreach (preg_split('/\r?\n/', $content) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $parts = preg_split('/\s+/', $line, 2);
            if (count($parts) === 2 && $parts[1] !== '') {
                $rel = $parts[1];
                // zip-slip defense: reject traversal ('..' segments), absolute
                // paths (leading '/') and backslash separators so a hostile
                // manifest cannot escape the docroot via extract/apply/backup.
                if (str_starts_with($rel, '/')
                    || str_contains($rel, '\\')
                    || in_array('..', explode('/', $rel), true)) {
                    continue;
                }
                if (str_starts_with($rel, './')) {
                    $rel = substr($rel, 2);
                }
                $manifest[$rel] = $parts[0];
            }
        }
        return $manifest;
    }

    /**
     * Target DB revision for the inline revision run after apply. Derived from
     * the NEWLY applied revision.php (the bootstrap-time PHPWCMS_REVISION
     * constant still holds the pre-update value). Falls back to the constant
     * only if the file is missing or the pattern does not match.
     */
    private function targetRevision(): int
    {
        $revisionFile = PHPWCMS_ROOT . '/include/inc_lib/revision/revision.php';
        $source = is_file($revisionFile) ? (string)@file_get_contents($revisionFile) : '';
        if ($source !== '' && preg_match('/(?:const|define\s*\(\s*[\'"])\s*PHPWCMS_REVISION[\'"]?\s*[=,]\s*[\'"]?(\d+)[\'"]?/i', $source, $m)) {
            return (int)$m[1];
        }
        return (int)PHPWCMS_REVISION;
    }
}
