#!/usr/bin/php
<?php
/*
  +----------------------------------------------------------------------+
  | Copyright (c) 1997-2023 The PHP Group                                |
  +----------------------------------------------------------------------+
  | This source file is subject to version 3.01 of the PHP license,      |
  | that is bundled with this package in the file LICENSE, and is        |
  | available through the world-wide-web at the following url:           |
  | https://www.php.net/license/3_01.txt.                                |
  | If you did not receive a copy of the PHP license and are unable to   |
  | obtain it through the world-wide-web, please send a note to          |
  | license@php.net, so we can mail you a copy immediately.              |
  +----------------------------------------------------------------------+
  | Authors:    Jakub Vrana <vrana@php.net>                              |
  +----------------------------------------------------------------------+

  $Id$
*/

if (!isset($_SERVER["argv"][1])) {
	echo "Purpose: Check XML syntax of single PHP manual file.\n";
	echo "Usage: xml-check.php filename.xml [xmllint-command]\n";
	echo "Note: Links are not checked.\n";
	exit();
}

$filename = $_SERVER["argv"][1];
$xml = file_get_contents($filename);
if ($xml === false) {
	exit(1);
}

$base = dirname(__DIR__, 2) . '/en';
if (!is_readable("$base/temp/conf.dtd")) {
	fwrite(STDERR, "Run php doc-base/configure.php for your language first.\n");
	exit(1);
}

// Use the manual's entity declarations without changing source line numbers.
preg_match('/^(?:\xEF\xBB\xBF)?(?:<\?xml\s.*?\?>)?/s', $xml, $declaration);
$xml = substr_replace($xml, '<!DOCTYPE PHPDOC SYSTEM "temp/conf.dtd">', strlen($declaration[0]), 0);

$input = tmpfile();
fwrite($input, $xml);
rewind($input);
$xmllint = $_SERVER["argv"][2] ?? "xmllint";
$process = proc_open(
	[$xmllint, '--nonet', '--loaddtd', '--noout', '-'],
	[$input, STDOUT, ['pipe', 'w']],
	$pipes,
	$base
);
if (!$process) {
	exit(1);
}
$errors = stream_get_contents($pipes[2]);
fclose($pipes[2]);
$status = proc_close($process);

// xmllint can report undeclared entities without a non-zero exit status.
if ($errors !== '' || $status !== 0) {
	fwrite(STDERR, str_replace('-:', "$filename:", $errors));
	exit(1);
}
