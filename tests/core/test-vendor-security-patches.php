<?php
// tests/core/test-vendor-security-patches.php
// Local backports for CVE-2026-111234 (SimplePie) and CVE-2026-142188
// (HTMLPurifier). Remove once fixed Composer releases are installed.
// Run: php74 tests/core/test-vendor-security-patches.php

require_once __DIR__ . '/../../include/vendor/autoload.php';

echo 'Testing vendor security backports...' . PHP_EOL;

// SimplePie: local paths are rejected instead of read into the feed body.
$simplepie = new \SimplePie\SimplePie();
$simplepie->enable_cache(false);
$simplepie->set_feed_url(__FILE__);
assert($simplepie->init() === false, 'SimplePie rejects local feed paths');
assert($simplepie->error() === 'Fetching local feeds not supported', 'SimplePie reports local feed rejection');

$file = new \SimplePie\File(__FILE__);
assert($file->success === false, 'SimplePie File rejects local paths');
assert(
    strpos((string)$file->error, 'Fetching non-http(s) URI scheme not allowed') !== false,
    'SimplePie File rejection message'
);

// HTMLPurifier: URI.HostBlacklist matches host names case-insensitively.
$config = \HTMLPurifier_Config::createDefault();
$config->set('Cache.DefinitionImpl', null);
$config->set('URI.HostBlacklist', array('example.com'));
$purifier = new \HTMLPurifier($config);

$output = $purifier->purify('<a href="http://EXAMPLE.COM/x">x</a>');
assert(strpos($output, 'EXAMPLE.COM') === false, 'HTMLPurifier blocks mixed-case blacklisted host');
$output = $purifier->purify('<a href="http://allowed.test/x">x</a>');
assert(strpos($output, 'allowed.test') !== false, 'HTMLPurifier keeps non-blacklisted host');

$config = \HTMLPurifier_Config::createDefault();
$config->set('Cache.DefinitionImpl', null);
$config->set('URI.HostBlacklist', array('EXAMPLE.COM'));
$purifier = new \HTMLPurifier($config);
$output = $purifier->purify('<a href="http://example.com/x">x</a>');
assert(strpos($output, 'example.com') === false, 'HTMLPurifier matches mixed-case blacklist entry');

echo 'All vendor security backport tests PASSED!' . PHP_EOL;
