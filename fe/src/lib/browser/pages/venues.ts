export {};

const searchInput = document.querySelector<HTMLInputElement>("#venueSearch");
const locationFilter = document.querySelector<HTMLSelectElement>(
	"#venueLocationFilter",
);
const clearButton =
	document.querySelector<HTMLButtonElement>("#venueSearchClear");
const resultCount = document.querySelector<HTMLElement>("#venueResultCount");
const countLabel = document.querySelector<HTMLElement>("#venueCountLabel");
const emptyState = document.querySelector<HTMLElement>("#venueNoResults");
const loadMoreButton =
	document.querySelector<HTMLButtonElement>("#venueLoadMore");
const venues = Array.from(
	document.querySelectorAll<HTMLElement>("[data-venue-item]"),
);
const venueBatchSize = 10;
let visibleVenueCount = Math.min(venueBatchSize, venues.length);
const compareBar = document.querySelector<HTMLElement>("#venueCompareBar");
const compareCount = document.querySelector<HTMLElement>("#venueCompareCount");
const compareOpenButton =
	document.querySelector<HTMLButtonElement>("#venueCompareOpen");
const compareClearButton =
	document.querySelector<HTMLButtonElement>("#venueCompareClear");
const compareDialog = document.querySelector<HTMLDialogElement>(
	"#venueCompareDialog",
);
const compareCards = document.querySelector<HTMLElement>("#venueCompareCards");
const compareButtons = Array.from(
	document.querySelectorAll<HTMLButtonElement>("[data-venue-compare-toggle]"),
);
const maxCompareVenues = 3;
const selectedVenueKeys = new Set<string>();
const venueByKey = new Map<string, HTMLElement>();

for (const venue of venues) {
	const key = venue.dataset.venueKey;
	if (key) venueByKey.set(key, venue);
}

function normalize(value: string): string {
	return value
		.normalize("NFD")
		.replace(/[\u0300-\u036f]/g, "")
		.toLocaleLowerCase()
		.trim();
}

function selectedVenues(): HTMLElement[] {
	const selected: HTMLElement[] = [];
	for (const key of selectedVenueKeys) {
		const venue = venueByKey.get(key);
		if (venue) selected.push(venue);
	}
	return selected;
}

function renderComparisonCards(): void {
	if (!compareCards || !compareDialog) return;
	const selected = selectedVenues();
	const grid = document.createElement("div");
	grid.className = "venue-compare-grid";

	for (const venue of selected) {
		const card = document.createElement("article");
		card.className = "venue-compare-card";

		const title = document.createElement("h3");
		title.textContent = venue.dataset.name || "";
		card.append(title);

		const fields = document.createElement("dl");
		fields.className = "venue-compare-fields";
		const details = [
			{
				label: compareDialog.dataset.cityLabel || "",
				value: venue.dataset.city,
			},
			{
				label: compareDialog.dataset.addressLabel || "",
				value: venue.dataset.address,
			},
			{
				label: compareDialog.dataset.overviewLabel || "",
				value: venue.dataset.description,
			},
		];

		for (const detail of details) {
			const field = document.createElement("div");
			field.className = "venue-compare-field";
			const label = document.createElement("dt");
			label.textContent = detail.label;
			const value = document.createElement("dd");
			value.textContent =
				detail.value || compareDialog.dataset.unavailableLabel || "";
			field.append(label, value);
			fields.append(field);
		}
		card.append(fields);

		const mapHref = venue.dataset.mapHref || "";
		if (/^https?:\/\//i.test(mapHref)) {
			const link = document.createElement("a");
			link.href = mapHref;
			link.target = "_blank";
			link.rel = "noopener noreferrer";
			link.textContent = compareDialog.dataset.mapLabel || "";
			link.setAttribute(
				"aria-label",
				`${link.textContent}: ${venue.dataset.name || ""}`,
			);
			const footer = document.createElement("div");
			footer.className = "venue-compare-card-footer";
			footer.append(link);
			card.append(footer);
		} else {
			const footer = document.createElement("div");
			footer.className = "venue-compare-card-footer text-sm text-stone-warm";
			footer.textContent = compareDialog.dataset.unavailableLabel || "";
			card.append(footer);
		}
		grid.append(card);
	}
	compareCards.replaceChildren(grid);
}

function renderCompareSelection(): void {
	const count = selectedVenueKeys.size;
	if (compareBar) compareBar.hidden = count === 0;
	if (compareCount) {
		compareCount.textContent = (
			compareCount.dataset.countTemplate || ""
		).replace("{count}", String(count));
	}
	if (compareOpenButton) compareOpenButton.disabled = count < 2;

	for (const button of compareButtons) {
		const key = button.dataset.venueKey || "";
		const selected = selectedVenueKeys.has(key);
		const label = selected
			? button.dataset.removeLabel || ""
			: button.dataset.selectLabel || "";
		button.textContent = label;
		button.setAttribute("aria-pressed", String(selected));
		button.setAttribute(
			"aria-label",
			`${label}: ${venueByKey.get(key)?.dataset.name || ""}`,
		);
		button.disabled = !selected && count >= maxCompareVenues;
	}
}

function filterVenues(): void {
	const query = normalize(searchInput?.value || "");
	const selectedCity = normalize(locationFilter?.value || "");
	let matchingCount = 0;
	let shownCount = 0;

	for (const venue of venues) {
		const searchableText = normalize(venue.dataset.search || "");
		const venueCity = normalize(venue.dataset.city || "");
		const legacyAddress = normalize(venue.dataset.address || "");
		const matchesSearch = !query || searchableText.includes(query);
		const matchesCity =
			!selectedCity ||
			(venueCity
				? venueCity === selectedCity
				: legacyAddress.includes(selectedCity) ||
					(selectedCity === "bekasi" && /\bbks\b/.test(legacyAddress)));
		const matches = matchesSearch && matchesCity;
		venue.hidden = !matches || shownCount >= visibleVenueCount;
		if (matches) {
			matchingCount += 1;
			if (!venue.hidden) shownCount += 1;
		}
	}

	if (resultCount) resultCount.textContent = String(matchingCount);
	if (countLabel) {
		countLabel.textContent =
			matchingCount === 1
				? countLabel.dataset.singular || ""
				: countLabel.dataset.plural || "";
	}
	if (emptyState) emptyState.hidden = matchingCount > 0;
	if (clearButton) clearButton.hidden = !query;
	if (loadMoreButton) loadMoreButton.hidden = shownCount >= matchingCount;
}

function resetVisibleVenues(): void {
	visibleVenueCount = Math.min(venueBatchSize, venues.length);
	filterVenues();
}

function showNextVenueBatch(): void {
	if (!loadMoreButton || loadMoreButton.hidden) return;
	visibleVenueCount = Math.min(
		visibleVenueCount + venueBatchSize,
		venues.length,
	);
	filterVenues();
}

searchInput?.addEventListener("input", resetVisibleVenues);
locationFilter?.addEventListener("change", resetVisibleVenues);
clearButton?.addEventListener("click", () => {
	if (!searchInput) return;
	searchInput.value = "";
	resetVisibleVenues();
	searchInput.focus();
});
loadMoreButton?.addEventListener("click", showNextVenueBatch);

if (loadMoreButton && "IntersectionObserver" in window) {
	const loadMoreObserver = new IntersectionObserver(
		(entries) => {
			if (entries.some((entry) => entry.isIntersecting)) {
				showNextVenueBatch();
			}
		},
		{ rootMargin: "300px 0px" },
	);
	loadMoreObserver.observe(loadMoreButton);
}

for (const button of compareButtons) {
	button.addEventListener("click", () => {
		const key = button.dataset.venueKey;
		if (!key) return;

		if (selectedVenueKeys.has(key)) {
			selectedVenueKeys.delete(key);
		} else if (selectedVenueKeys.size < maxCompareVenues) {
			selectedVenueKeys.add(key);
		}
		renderCompareSelection();
	});
}

compareOpenButton?.addEventListener("click", () => {
	if (selectedVenueKeys.size < 2 || !compareDialog) return;
	renderComparisonCards();
	compareDialog.showModal();
});

compareClearButton?.addEventListener("click", () => {
	selectedVenueKeys.clear();
	renderCompareSelection();
});

renderCompareSelection();
