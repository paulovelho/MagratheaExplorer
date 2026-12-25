<?php

namespace MagratheaExplorer;

/**
 * What the admin's "Instance settings" page may change in processing.conf, and how it rewrites
 * the file: the keys, their validation (the same rules ExplorerConfig reads them with, so a
 * saved value never makes a request fail with 5004) and a line-based edit of ONE section that
 * keeps every comment, every other section and every key it doesn't list.
 *
 * `processor_command` is deliberately NOT here: it's an argv Explorer executes as the web user,
 * so whoever can write it can run code on the server. It stays hand-edited, and Apply() never
 * touches a key outside KEYS.
 */
class ProcessingConfigFile {

	/** group => [key => spec]. type: bool | size | int | header | ports | path. `min` only for int. */
	public const KEYS = [
		"Uploads" => [
			"verbatim_default" => ["type" => "bool", "default" => "false", "help" => "Images an upload doesn't flag verbatim: false strips metadata and re-encodes; true stores the bytes as sent. A key's own setting overrides it."],
			"convert_max_bytes" => ["type" => "size", "default" => "25M", "help" => "Non-verbatim images above this are refused with 4131. Accepts 25M."],
			"convert_max_pixels" => ["type" => "int", "default" => "40000000", "help" => "Same, in pixels (width x height)."],
			"processing_tmp_path" => ["type" => "path", "default" => "api/tmp", "help" => "Scratch folder: cron locks, fetched files, processor job folders, source_url downloads. Absolute, writable by the cron user."],
		],
		"Image processor" => [
			"processor_timeout_s" => ["type" => "int", "default" => "120", "help" => "The processor is killed after this many seconds."],
			"processor_memory_mb" => ["type" => "int", "default" => "384", "help" => "Its memory cap. Grows with the image's width (a 200 MP square needs ~210 MB). Change together with max_pixels, then run api/processor/run-fixtures.php."],
			"max_pixels" => ["type" => "int", "default" => "200000000", "help" => "Images above this (width x height) aren't decoded."],
			"inline_max_bytes" => ["type" => "size", "default" => "16M", "help" => "Renditions are made during the upload up to this size..."],
			"inline_max_pixels" => ["type" => "int", "default" => "40000000", "help" => "...and this many pixels. Bigger ones wait for cron.php --process."],
		],
		"Cron" => [
			"cron_process_max_files" => ["type" => "int", "default" => "20", "help" => "cron.php --process: jobs per run, at most."],
			"cron_process_max_s" => ["type" => "int", "default" => "50", "help" => "No job starts after this many seconds into a run. Keep it under the cron interval."],
			"processing_max_attempts" => ["type" => "int", "default" => "3", "help" => "A failing job is tried this many times in all."],
		],
		"Provisioning and retries" => [
			"client_ip_header" => ["type" => "header", "default" => "REMOTE_ADDR", "help" => "Behind a proxy (Cloudflare), the header holding the client's IP, e.g. CF-Connecting-IP. Only when EVERY request comes through that proxy: anyone reaching the server directly can send that header."],
			"idempotency_retention_h" => ["type" => "int", "default" => "24", "min" => 24, "help" => "Hours a retry with the same Idempotency-Key gets the first result. 24 at least."],
		],
		"Uploads from a URL" => [
			"source_url_enabled" => ["type" => "bool", "default" => "false", "help" => "Lets any key holder make the server open outbound HTTPS connections (public addresses only). Needs ext-curl."],
			"source_url_timeout_s" => ["type" => "int", "default" => "90", "help" => "The whole download, redirects included. Keep it under 100 behind Cloudflare."],
			"source_url_ports" => ["type" => "ports", "default" => "443 only", "help" => "Ports besides 443, comma-separated."],
		],
		"Folder deletes" => [
			"folder_delete_inline_files" => ["type" => "int", "default" => "200", "help" => "DELETE /folder/:uuid?recursive=1 deletes up to this many files in the request; the rest is left to cron."],
			"folder_delete_max_s" => ["type" => "int", "default" => "15", "help" => "Seconds a cron run spends on it."],
		],
	];

	/** key => spec, flat. */
	public static function Specs(): array {
		return array_merge(...array_values(self::KEYS));
	}

	/**
	 * Checks a posted value. Empty = "use the default" (the line is commented out).
	 * @return array{0: ?string, 1: ?string} [value to write, error]. [null, null] = remove.
	 */
	public static function Validate(string $key, string $raw): array {
		$specs = self::Specs();
		if(!isset($specs[$key])) return [null, "unknown key"];
		$raw = trim($raw);
		if($raw === "") return [null, null];
		$spec = $specs[$key];
		switch($spec["type"]) {
			case "bool":
				$bool = RequestBool::ParseValue($raw);
				return $bool === null ? [null, "true or false"] : [$bool ? "true" : "false", null];
			case "size":
				$bytes = ExplorerConfig::ParseSize($raw);
				return ($bytes === null || $bytes < 1) ? [null, "a size such as 25M, or a byte count"] : [strtoupper($raw), null];
			case "int":
				$min = $spec["min"] ?? 1;
				if(preg_match('/^\d{1,12}$/', $raw) !== 1 || (int)$raw < $min) return [null, "a whole number, ".$min." at least"];
				return [(string)(int)$raw, null];
			case "header":
				return preg_match('/^[A-Za-z0-9-]{1,64}$/', $raw) === 1 ? [$raw, null] : [null, "a header name: letters, digits and dashes"];
			case "ports":
				$ports = [];
				foreach(explode(",", $raw) as $port) {
					$port = trim($port);
					if(preg_match('/^\d{1,5}$/', $port) !== 1 || (int)$port < 1 || (int)$port > 65535) return [null, "ports from 1 to 65535, comma-separated"];
					$ports[] = (string)(int)$port;
				}
				return [implode(",", $ports), null];
			case "path":
				// No quote, backslash, $ or control character: the value goes between double quotes in an ini file.
				if(preg_match('/^\/[^\x00-\x1f"\\\\$]*$/', $raw) !== 1 || str_contains($raw, "/../") || str_ends_with($raw, "/..")) {
					return [null, "an absolute path, without quotes, backslashes or $"];
				}
				return [rtrim($raw, "/") === "" ? "/" : rtrim($raw, "/"), null];
		}
		return [null, "unknown type"];
	}

	/**
	 * Returns $content with the listed keys of [$section] set (a string) or commented out (null).
	 * A key that has an active line is edited in place; one that only has a commented template
	 * line gets its line right after it; otherwise it goes at the end of the section. Nothing
	 * outside KEYS is touched. The result is parsed back: it must be valid ini with exactly the
	 * values asked for, or this throws and the caller writes nothing.
	 *
	 * @param array<string, ?string> $values already validated
	 * @throws \InvalidArgumentException section or key unknown
	 * @throws \RuntimeException the result wouldn't read back as asked
	 */
	public static function Apply(string $content, string $section, array $values): string {
		$specs = self::Specs();
		$eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
		$lines = preg_split('/\r\n|\r|\n/', $content);

		foreach($values as $key => $value) {
			if(!isset($specs[$key])) throw new \InvalidArgumentException("Key not editable: ".$key);
			[$start, $end] = self::SectionRange($lines, $section);
			$active = $commented = null;
			$quotedKey = preg_quote($key, "/");
			for($i = $start + 1; $i < $end; $i++) {
				if(preg_match('/^\s*'.$quotedKey.'\s*=/', $lines[$i]) === 1) $active = $i; // the last one wins in ini
				elseif(preg_match('/^\s*;\s*'.$quotedKey.'\s*=/', $lines[$i]) === 1) $commented = $i;
			}
			if($value === null) {
				if($active !== null) {
					preg_match('/^(\s*)/', $lines[$active], $m);
					$lines[$active] = $m[1]."; ".ltrim($lines[$active]);
				}
				continue;
			}
			$indent = "\t";
			$anchor = $active ?? $commented;
			if($anchor !== null && preg_match('/^(\s*)/', $lines[$anchor], $m) === 1) $indent = $m[1];
			$line = $indent.$key.' = "'.$value.'"';
			if($active !== null) {
				$lines[$active] = $line;
			} elseif($commented !== null) {
				array_splice($lines, $commented + 1, 0, [$line]);
			} else {
				$at = $end;
				while($at - 1 > $start && trim($lines[$at - 1]) === "") $at--;
				array_splice($lines, $at, 0, [$line]);
			}
		}

		$result = implode($eol, $lines);
		$parsed = @parse_ini_string($result, true);
		if($parsed === false || !isset($parsed[$section])) throw new \RuntimeException("The edited file wouldn't parse");
		foreach($values as $key => $value) {
			$read = $parsed[$section][$key] ?? null;
			if($value === null ? $read !== null : (string)$read !== $value) throw new \RuntimeException("The edited file wouldn't read back `".$key."` as asked");
		}
		return $result;
	}

	/** [index of the section's header line, index after its last line]. */
	private static function SectionRange(array $lines, string $section): array {
		$start = null;
		foreach($lines as $i => $line) {
			if(preg_match('/^\s*\[([^\]]*)\]\s*$/', $line, $m) !== 1) continue;
			if($start !== null) return [$start, $i];
			if(trim($m[1]) === $section) $start = $i;
		}
		if($start === null) throw new \InvalidArgumentException("No [".$section."] section");
		return [$start, count($lines)];
	}

}
