<?php

namespace MagratheaExplorer;

// Absolute: the CLI (vendor/bin/magrathea) loads this class too, from another working directory.
require_once __DIR__."/../api.php";

use Magrathea\Admin\Admin;
use Magrathea\Admin\AdminMenu;
use Magrathea\Admin\Features\ApiExplorer\ApiExplorer;
use MagratheaExplorer\Key\KeyAdmin;
use MagratheaExplorer\Key\ScheduledDeletionAdmin;
use MagratheaExplorer\Processing\ProcessingAdmin;
use MagratheaExplorer\Provisioning\ProvisioningAdmin;
use MagratheaExplorer\Share\ShareAdmin;

class MagratheaExplorerAdmin extends Admin implements \Magrathea\Admin\iAdmin {

	private $features = [];

	public function Initialize() {
		try {
			\Magrathea\MagratheaPHP::Instance()->Connect();
			$appName = SystemApi::AppName();
		} catch(\Exception $ex) {
			$appName = SystemApi::DEFAULT_APP_NAME;
		}
		$this->SetTitle($appName." Admin");
		$this->SetPrimaryColor("#0e6b91");
		$this->favicon = __DIR__."/assets/favicon.svg";
		parent::Initialize();
	}

	public function Auth($user): bool {
		return !empty($user->id);
	}

	public function LoadApi() {
		$api = new MagratheaExplorerApi();
		$apiFeature = new ApiExplorer();
		$apiFeature->SetApi($api);
		$this->features["api"] = $apiFeature;
		$this->AddFeature($apiFeature);
	}

	public function SetFeatures() {
		parent::SetFeatures();
		$this->LoadApi();
		$this->features["key"] = new KeyAdmin();
		$this->features["provisioning"] = new ProvisioningAdmin();
		$this->features["scheduled-deletion"] = new ScheduledDeletionAdmin();
		$this->features["browser"] = new BrowserAdmin();
		$this->features["storage"] = new StorageAdmin();
		$this->features["import"] = new ImportAdmin();
		$this->features["duplicates"] = new DuplicatesAdmin();
		$this->features["processing"] = new ProcessingAdmin();
		$this->features["processing-config"] = new ProcessingConfigAdmin();
		$this->features["share"] = new ShareAdmin();
		$this->AddFeaturesArray($this->features);
	}

	public function BuildMenu(): AdminMenu {
		$menu = new AdminMenu();
		$menu
			->Add($this->features["browser"]->GetMenuItem())
			->Add($this->features["import"]->GetMenuItem())
			->Add($this->features["duplicates"]->GetMenuItem())
			->Add($this->features["processing"]->GetMenuItem())
			->Add($this->features["processing-config"]->GetMenuItem())
			->Add($this->features["share"]->GetMenuItem())
			->Add($this->features["key"]->GetMenuItem())
			->Add($this->features["provisioning"]->GetMenuItem())
			->Add($this->features["scheduled-deletion"]->GetMenuItem())
			->Add($this->features["storage"]->GetMenuItem())

			->Add($menu->CreateTitle("Api"))
			->Add($this->features["api"]->GetMenuItem())

			->Add($menu->CreateSpace())
			->Add(["title" => "Magrathea", "type" => "main"]);
		$this->AddMagratheaMenu($menu);

		$menu->Add($menu->GetLogoutMenuItem());
		return $menu;
	}

}
