import { describe, expect, it } from "vitest";
import { normalizeIdentity } from "../src/lib/services/siteIdentityService.js";

describe("identitas analitik situs", () => {
	it("memakai GTM Sagita secara default dan tetap mengizinkan ID konfigurasi", () => {
		expect(normalizeIdentity({}).gaId).toBe("GTM-M38Z355M");
		expect(normalizeIdentity({ google_analytics_id: "G-1234567890" }).gaId).toBe(
			"G-1234567890",
		);
	});
});
