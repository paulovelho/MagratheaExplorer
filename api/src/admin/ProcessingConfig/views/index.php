<?php

use Magrathea\Admin\AdminElements;

/** @var string $featureId */
/** @var string $filePath */
/** @var string $environment */
/** @var bool $fileExists */
/** @var array $current */
/** @var array $groups */
/** @var ?string $processorCommand */

$elements = AdminElements::Instance();
$elements->Header("Instance settings");
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);

?>
<div class="container">
	<div class="row">
		<div class="col-12">
			<p>
				File: <code><?=$e($filePath)?></code>, section <code>[<?=$e($environment)?>]</code>.
				Empty = the default (shown as the placeholder; the line is commented out). Comments and other sections stay as they are.
			</p>
			<? if(!$fileExists): ?>
				<? $elements->Alert("The file doesn't exist. Copy <code>api/configs/processing.conf.sample</code> to <code>processing.conf</code> first.", "warning", false); ?>
			<? endif; ?>
		</div>
	</div>

	<? foreach($groups as $title => $keys): ?>
	<div class="card mb-3">
		<div class="card-header"><?=$e($title)?></div>
		<div class="card-body">
			<? foreach($keys as $key => $spec): ?>
			<div class="row mb-2">
				<div class="col-4"><label for="pconf-<?=$e($key)?>"><code><?=$e($key)?></code></label></div>
				<div class="col-8">
					<? if($spec["type"] === "bool"): ?>
					<select class="form-select" id="pconf-<?=$e($key)?>" data-pconf-key="<?=$e($key)?>">
						<? foreach(["" => "default (".$spec["default"].")", "true" => "true", "false" => "false"] as $v => $label): ?>
						<option value="<?=$e($v)?>"<?= (string)($current[$key] ?? "") === $v ? " selected" : "" ?>><?=$e($label)?></option>
						<? endforeach; ?>
					</select>
					<? else: ?>
					<input type="text" class="form-control" id="pconf-<?=$e($key)?>" data-pconf-key="<?=$e($key)?>"
						value="<?=$e($current[$key] ?? "")?>" placeholder="<?=$e($spec["default"])?>" />
					<? endif; ?>
					<small class="text-muted"><?=$e($spec["help"])?></small>
				</div>
			</div>
			<? endforeach; ?>
		</div>
	</div>
	<? endforeach; ?>

	<div class="card mb-3">
		<div class="card-header">Not editable here</div>
		<div class="card-body">
			<p class="mb-1"><code>processor_command</code>: <code><?= $processorCommand === null ? "not set" : $e($processorCommand) ?></code></p>
			<small class="text-muted">
				It's a program Explorer runs as the web user, so it can only be changed by hand on the server
				(whoever could edit it here could run code there).
			</small>
		</div>
	</div>

	<div class="row mt-2">
		<div class="col-12 right">
			<? $elements->Button("Save", "saveProcessingConfig(".$e(json_encode($featureId)).");", ["btn-success"]); ?>
		</div>
	</div>
	<div class="row mt-2">
		<div class="col-sm-12" id="pconf-result"></div>
	</div>
</div>
