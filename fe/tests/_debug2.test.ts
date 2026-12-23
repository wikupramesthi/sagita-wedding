import request from "supertest";
import { beforeEach, describe, expect, it, vi } from "vitest";

const { apiRequestMock } = vi.hoisted(() => ({ apiRequestMock: vi.fn() }));
vi.mock("../src/lib/services/apiClient.js", () => ({
	default: apiRequestMock,
}));

vi.mock("../src/lib/services/siteIdentityService.js", () => ({
	resolveSite: () => ({
		name: "Sagita Wedding",
		tagline: "Wedding Planner",
		description: "Deskripsi uji.",
		address: "Jl. Uji",
		phone: "0812",
		phoneTel: "+62812",
		email: "uji@example.com",
		instagramHandle: "sagita.test",
		instagramHref: "https://www.instagram.com/sagita.test/",
		facebookHref: "",
		youtubeHref: "",
		tiktokHref: "",
		logoUrl: "https://example.test/sagita-logo.webp",
		logoWhiteUrl: "/img/logo-white.webp",
	}),
}));
vi.mock("../src/lib/services/siteStatsService.js", () => ({ formatStatCount: (v: unknown) => String(v ?? 0) }));

const getPageBatch = vi.fn(async () => ({ contentUpdatedAt: "2026-01-01T00:00:00Z" }));
vi.mock("../src/lib/services/batchService.js", () => ({
	getPageBatch: (page: string, params?: Record<string, unknown>) => getPageBatch(page, params),
}));

const { createApp } = await import("./helpers/createApp.js");
const app = createApp();

beforeEach(() => {
	vi.clearAllMocks();
	apiRequestMock.mockImplementation(async (path: string) => {
		const page = Number(new URL(`http://localhost${path}`).searchParams.get("page") ?? 1);
		if (path.startsWith("/packages?"))
			return page === 1
				? { data: [{ slug: "paket-uji" }], meta: { last_page: 2 } }
				: { data: [{ slug: "paket-uji-2" }], meta: { last_page: 2 } };
		if (path.startsWith("/articles")) return [{ slug: "panduan-venue" }];
		if (path.startsWith("/pages")) return [{ slug: "tentang" }];
		return [];
	});
});

describe("debug", () => {
	it("sitemap", async () => {
		const res = await request(app).get("/sitemap.xml");
		// write to file for inspection
		const fs = await import('node:fs');
		fs.writeFileSync('/tmp/sitemap_debug.txt', `STATUS=${res.status}\nHAS=${res.text.includes("paket-uji")}\nCALLS=${JSON.stringify(apiRequestMock.mock.calls)}\n---\n${res.text}`);
		expect(res.status).toBe(200);
	});
});
