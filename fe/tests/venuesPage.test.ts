import { JSDOM } from "jsdom";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const html = `
<div id="venueCompareBar" hidden>
  <p id="venueCompareCount" data-count-template="{count} of 3 venues selected"></p>
  <button id="venueCompareOpen" type="button" disabled>Compare venues</button>
  <button id="venueCompareClear" type="button">Clear selection</button>
</div>
<article data-venue-item data-venue-key="venue-a" data-name="Venue A" data-city="Jakarta" data-address="Street A" data-description="Garden venue" data-map-href="https://maps.test/a"></article>
<article data-venue-item data-venue-key="venue-b" data-name="Venue B" data-city="Bogor" data-address="Street B" data-description="Hall venue" data-map-href="https://maps.test/b"></article>
<article data-venue-item data-venue-key="venue-c" data-name="Venue C" data-city="Depok" data-address="Street C" data-description="Rooftop venue" data-map-href="https://maps.test/c"></article>
<article data-venue-item data-venue-key="venue-d" data-name="Venue D" data-city="Bekasi" data-address="Street D" data-description="Hotel venue" data-map-href="https://maps.test/d"></article>
<button type="button" class="venue-compare-toggle" data-venue-compare-toggle data-venue-key="venue-a" data-select-label="Compare" data-remove-label="Remove from comparison"></button>
<button type="button" class="venue-compare-toggle" data-venue-compare-toggle data-venue-key="venue-b" data-select-label="Compare" data-remove-label="Remove from comparison"></button>
<button type="button" class="venue-compare-toggle" data-venue-compare-toggle data-venue-key="venue-c" data-select-label="Compare" data-remove-label="Remove from comparison"></button>
<button type="button" class="venue-compare-toggle" data-venue-compare-toggle data-venue-key="venue-d" data-select-label="Compare" data-remove-label="Remove from comparison"></button>
<dialog id="venueCompareDialog" data-city-label="City" data-address-label="Address" data-overview-label="Overview" data-map-label="View map" data-unavailable-label="Not available">
  <div id="venueCompareCards"></div>
</dialog>`;

describe("public venue comparison", () => {
	let dom: InstanceType<typeof JSDOM>;
	let previousDocument: PropertyDescriptor | undefined;

	beforeEach(async () => {
		vi.resetModules();
		dom = new JSDOM(html, { url: "http://localhost:3000/venues" });
		previousDocument = Object.getOwnPropertyDescriptor(globalThis, "document");
		Object.defineProperty(globalThis, "document", {
			configurable: true,
			value: dom.window.document,
		});
		Object.defineProperty(dom.window.HTMLDialogElement.prototype, "showModal", {
			configurable: true,
			value(this: HTMLDialogElement) {
				this.setAttribute("open", "");
			},
		});

		await import("../src/lib/browser/pages/venues.ts");
	});

	afterEach(() => {
		if (previousDocument) {
			Object.defineProperty(globalThis, "document", previousDocument);
		} else {
			delete (globalThis as { document?: Document }).document;
		}
		dom.window.close();
	});

	it("requires two selections and renders the selected venue details", () => {
		const buttons = Array.from(
			document.querySelectorAll<HTMLButtonElement>(
				"[data-venue-compare-toggle]",
			),
		);
		const compareButton =
			document.querySelector<HTMLButtonElement>("#venueCompareOpen");
		const dialog = document.querySelector<HTMLDialogElement>(
			"#venueCompareDialog",
		);

		expect(buttons[0].textContent).toBe("Compare");
		buttons[0].click();
		expect(buttons[0].textContent).toBe("Remove from comparison");
		expect(buttons[0].getAttribute("aria-pressed")).toBe("true");
		expect(compareButton?.disabled).toBe(true);
		expect(document.querySelector("#venueCompareCount")?.textContent).toBe(
			"1 of 3 venues selected",
		);

		buttons[1].click();
		expect(compareButton?.disabled).toBe(false);
		compareButton?.click();

		expect(dialog?.open).toBe(true);
		expect(document.querySelectorAll(".venue-compare-card")).toHaveLength(2);
		expect(document.querySelector("#venueCompareCards")?.textContent).toContain(
			"Venue A",
		);
		expect(document.querySelector("#venueCompareCards")?.textContent).toContain(
			"Garden venue",
		);
		expect(
			document.querySelector<HTMLAnchorElement>(
				'#venueCompareCards a[href="https://maps.test/a"]',
			),
		).not.toBeNull();
	});

	it("limits selection to three venues and allows clearing the selection", () => {
		const buttons = Array.from(
			document.querySelectorAll<HTMLButtonElement>(
				"[data-venue-compare-toggle]",
			),
		);

		buttons[0].click();
		buttons[1].click();
		buttons[2].click();
		expect(buttons[3].disabled).toBe(true);
		expect(document.querySelector("#venueCompareCount")?.textContent).toBe(
			"3 of 3 venues selected",
		);

		document.querySelector<HTMLButtonElement>("#venueCompareClear")?.click();
		expect(
			document.querySelector("#venueCompareBar")?.hasAttribute("hidden"),
		).toBe(true);
		expect(buttons.every((button) => !button.disabled)).toBe(true);
	});
});
