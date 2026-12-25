<?php

namespace MagratheaExplorer;

use Magrathea\Admin\AdminElements;
use Magrathea\Admin\AdminFeature;
use Magrathea\Admin\iAdminFeature;
use Magrathea\Config;
use Magrathea\MagratheaPHP;

/**
 * Edits processing.conf's active section (the one magrathea.conf's use_environment picks): the
 * keys in ProcessingConfigFile::KEYS, validated like ExplorerConfig reads them, written with the
 * file's comments kept. `processor_command` is shown but never editable here: it runs a program
 * as the web user, so it stays hand-edited on the server.
 */
class ProcessingConfigAdmin extends AdminFeature implements iAdminFeature {

	use \MagratheaExplorer\AdminPostOnly;

	public string $featureName = "Instance settings";
	public string $featureId = "AdminProcessingConfig";

	public function __construct() {
		parent::__construct();
		$this->AddJs(__DIR__."/scripts.js");
		$this->SetClassPath(__DIR__);
	}

	public function Index() {
		$featureId = $this->featureId;
		$dir = MagratheaPHP::Instance()->GetConfigRoot();
		$filePath = $dir."/".ExplorerConfig::FILE;
		$environment = Config::Instance()->GetEnvironment();
		$fileExists = is_file($filePath);
		$current = $fileExists ? ExplorerConfig::ReadSection($dir, $environment) : [];
		$groups = ProcessingConfigFile::KEYS;
		$processorCommand = $current["processor_command"] ?? null;
		include(__DIR__."/views/index.php");
	}

	/** Saves the posted `values` (key => string, POST only). Nothing is written if any value is invalid. */
	public function Save() {
		$this->RefuseIfNotPost();
		$elements = AdminElements::Instance();
		$posted = $_POST["values"] ?? null;
		if(!is_array($posted)) {
			$elements->Alert("Nothing to save.", "danger");
			return;
		}
		$values = [];
		$errors = [];
		foreach(ProcessingConfigFile::Specs() as $key => $spec) {
			if(!array_key_exists($key, $posted)) continue;
			$raw = $posted[$key];
			if(!is_string($raw)) { $errors[] = [$key, "not a text value"]; continue; }
			[$value, $error] = ProcessingConfigFile::Validate($key, $raw);
			if($error !== null) $errors[] = [$key, $error];
			else $values[$key] = $value;
		}
		if(count($errors) > 0) {
			$list = implode("", array_map(fn($e) => "<li><code>".htmlspecialchars($e[0], ENT_QUOTES)."</code>: ".htmlspecialchars($e[1], ENT_QUOTES)."</li>", $errors));
			$elements->Alert("Nothing saved:<ul class='mb-0'>".$list."</ul>", "danger");
			return;
		}

		$filePath = MagratheaPHP::Instance()->GetConfigRoot()."/".ExplorerConfig::FILE;
		$shown = htmlspecialchars($filePath, ENT_QUOTES);
		$content = is_file($filePath) ? @file_get_contents($filePath) : false;
		if($content === false) {
			$elements->Alert("Could not read <code>".$shown."</code>. Create it from <code>processing.conf.sample</code> first.", "danger");
			return;
		}
		try {
			$new = ProcessingConfigFile::Apply($content, Config::Instance()->GetEnvironment(), $values);
		} catch(\InvalidArgumentException $ex) {
			$elements->Alert("Nothing saved: ".htmlspecialchars($ex->getMessage(), ENT_QUOTES)." in <code>".$shown."</code>.", "danger");
			return;
		} catch(\RuntimeException $ex) {
			$elements->Alert("Nothing saved: the edited file wouldn't read back as asked.", "danger");
			return;
		}
		if($new === $content) {
			$elements->Alert("Nothing changed.", "info");
			return;
		}
		// Temp file + rename: a request never reads a half-written file, and a full disk leaves the old one.
		$tmp = $filePath.".tmp".getmypid();
		$mode = @fileperms($filePath);
		if(@file_put_contents($tmp, $new, LOCK_EX) === false || ($mode !== false && !@chmod($tmp, $mode & 0777)) || !@rename($tmp, $filePath)) {
			@unlink($tmp);
			$elements->Alert("Could not write <code>".$shown."</code> (the web user needs write access to the file and its folder).", "danger");
			return;
		}
		if(function_exists("opcache_invalidate")) @opcache_invalidate($filePath, true);
		$elements->Alert("Saved to <code>".$shown."</code>. Takes effect on the next request.", "success");
	}

}
