function saveProcessingConfig(featureId) {
	let values = {};
	document.querySelectorAll("[data-pconf-key]").forEach(el => {
		values[el.dataset.pconfKey] = el.value;
	});
	callFeature(featureId, "Save", "POST", { values })
		.then(rs => {
			showOn("#pconf-result", rs);
		});
}
