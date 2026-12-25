<?php

namespace MagratheaExplorer\Tests\Shared;

use MagratheaExplorer\ProcessingConfigFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The admin's processing.conf editor: validation and a comment-preserving rewrite of one section. */
class ProcessingConfigFileTest extends TestCase {

	private const FILE = <<<'INI'
; header comment
[dev]
	; Killed after processor_timeout_s.
	processor_timeout_s = "120"
	; processor_command = '["/bin/true"]'
	processor_command = '["/bin/real"]'
	; source_url_ports = "8443"
	max_pixels = "200000000"

[production]
	processor_timeout_s = "60"
INI;

	public function testSetsAnActiveKeyInPlaceAndKeepsEverythingElse(): void {
		$out = ProcessingConfigFile::Apply(self::FILE, "dev", ["processor_timeout_s" => "90"]);
		$this->assertStringContainsString("\tprocessor_timeout_s = \"90\"\n", $out);
		$this->assertStringContainsString("; header comment", $out);
		$this->assertStringContainsString("; Killed after processor_timeout_s.", $out);
		$this->assertStringContainsString("processor_timeout_s = \"60\"", $out, "other section untouched");
		$this->assertStringContainsString("processor_command = '[\"/bin/real\"]'", $out);
	}

	public function testACommentedTemplateGetsItsLineRightAfterIt(): void {
		$out = ProcessingConfigFile::Apply(self::FILE, "dev", ["source_url_ports" => "8443,9443"]);
		$this->assertStringContainsString("\t; source_url_ports = \"8443\"\n\tsource_url_ports = \"8443,9443\"\n", $out);
	}

	public function testAKeyWithNoLineGoesAtTheEndOfItsSectionNotTheNext(): void {
		$out = ProcessingConfigFile::Apply(self::FILE, "dev", ["cron_process_max_s" => "40"]);
		$parsed = parse_ini_string($out, true);
		$this->assertSame("40", $parsed["dev"]["cron_process_max_s"]);
		$this->assertArrayNotHasKey("cron_process_max_s", $parsed["production"]);
	}

	public function testNullCommentsTheActiveLineOut(): void {
		$out = ProcessingConfigFile::Apply(self::FILE, "dev", ["max_pixels" => null]);
		$this->assertStringContainsString("\t; max_pixels = \"200000000\"", $out);
		$this->assertArrayNotHasKey("max_pixels", parse_ini_string($out, true)["dev"]);
	}

	public function testProcessorCommandAndUnknownKeysAreRefused(): void {
		foreach(["processor_command", "db_pass", "nope"] as $key) {
			try {
				ProcessingConfigFile::Apply(self::FILE, "dev", [$key => "x"]);
				$this->fail($key." was accepted");
			} catch(\InvalidArgumentException $ex) {
				$this->assertStringContainsString($key, $ex->getMessage());
			}
		}
		$this->assertSame([null, "unknown key"], ProcessingConfigFile::Validate("processor_command", '["/bin/sh"]'));
	}

	public function testMissingSectionThrows(): void {
		$this->expectException(\InvalidArgumentException::class);
		ProcessingConfigFile::Apply(self::FILE, "staging", ["max_pixels" => "1"]);
	}

	public function testCrLfFilesStayCrLf(): void {
		$out = ProcessingConfigFile::Apply(str_replace("\n", "\r\n", self::FILE), "dev", ["max_pixels" => "5"]);
		$this->assertSame(0, preg_match('/(?<!\r)\n/', $out));
	}

	#[DataProvider("valid")]
	public function testValidValues(string $key, string $in, ?string $out): void {
		$this->assertSame([$out, null], ProcessingConfigFile::Validate($key, $in));
	}

	public static function valid(): array {
		return [
			["max_pixels", " 100 ", "100"],
			["max_pixels", "", null],
			["verbatim_default", "TRUE", "true"],
			["verbatim_default", "off", "false"],
			["convert_max_bytes", "25m", "25M"],
			["source_url_ports", "8443, 9443", "8443,9443"],
			["client_ip_header", "CF-Connecting-IP", "CF-Connecting-IP"],
			["processing_tmp_path", "/var/www/tmp/", "/var/www/tmp"],
			["idempotency_retention_h", "48", "48"],
		];
	}

	#[DataProvider("invalid")]
	public function testInvalidValues(string $key, string $in): void {
		$this->assertNotNull(ProcessingConfigFile::Validate($key, $in)[1]);
	}

	public static function invalid(): array {
		return [
			["max_pixels", "0"], ["max_pixels", "-5"], ["max_pixels", "1e3"], ["max_pixels", "12 34"],
			["verbatim_default", "maybe"],
			["convert_max_bytes", "0"], ["convert_max_bytes", "25MB"],
			["source_url_ports", "0"], ["source_url_ports", "70000"], ["source_url_ports", "80;81"],
			["client_ip_header", "X-Real IP"], ["client_ip_header", "a\nb"],
			["processing_tmp_path", "relative/path"], ["processing_tmp_path", "/a/../b"], ["processing_tmp_path", '/a"b'], ["processing_tmp_path", '/a$b'], ["processing_tmp_path", "/a\nb"],
			["idempotency_retention_h", "23"],
		];
	}

	public function testEveryDefaultKeyIsReadByExplorerConfig(): void {
		// Guards the list against a typo: each key must appear in the sample the operator copies.
		$sample = file_get_contents(__DIR__."/../../configs/processing.conf.sample");
		foreach(ProcessingConfigFile::Specs() as $key => $_) {
			$this->assertMatchesRegularExpression('/^\s*;?\s*'.preg_quote($key, "/").'\s*=/m', $sample, $key);
		}
	}

}
