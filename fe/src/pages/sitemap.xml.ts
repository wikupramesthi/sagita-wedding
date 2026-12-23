import type { APIRoute } from "astro";
import { env } from "../lib/config/env.js";
import apiRequest, { apiEnvelopeRaw } from "../lib/services/apiClient.js";
import {
	type BatchPage,
	getPageBatch,
	getPageContentUpdatedAt,
} from "../lib/services/batchService.js";
import { toApiError } from "../lib/utils/errors.js";
import { logger } from "../lib/utils/logger.js";
import { cleanSlugLoose } from "../lib/utils/validate.js";

interface StaticUrl {
	path: string;
	changefreq: string;
	priority: string;
	batchPage?: BatchPage;
}

const STATIC_URLS: StaticUrl[] = [
	{ path: "/", changefreq: "daily", priority: "1.0", batchPage: "home" },
	{
		path: "/about",
		changefreq: "monthly",
		priority: "0.8",
		batchPage: "about",
	},
	{
		path: "/venues",
		changefreq: "weekly",
		priority: "0.9",
		batchPage: "venues",
	},
	{
		path: "/vendors",
		changefreq: "weekly",
		priority: "0.7",
		batchPage: "vendors",
	},
	{ path: "/blog", changefreq: "weekly", priority: "0.8", batchPage: "blog" },
	{
		path: "/packages",
		changefreq: "weekly",
		priority: "0.8",
		batchPage: "packages",
	},
	{
		path: "/event",
		changefreq: "weekly",
		priority: "0.7",
		batchPage: "events",
	},
	{ path: "/portofolio", changefreq: "monthly", priority: "0.5" },
	{ path: "/faq", changefreq: "monthly", priority: "0.6", batchPage: "faq" },
	{
		path: "/formulir-konsultasi",
		changefreq: "monthly",
		priority: "0.7",
		batchPage: "contact",
	},
];

const DYNAMIC_SOURCES = [
	{
		base: "/packages",
		endpoint: "/packages?per_page=50",
		changefreq: "weekly",
		priority: "0.7",
	},
	{
		base: "/blog",
		endpoint: "/articles",
		changefreq: "weekly",
		priority: "0.6",
	},
	{
		base: "/pages",
		endpoint: "/pages",
		changefreq: "monthly",
		priority: "0.5",
	},
];

const XML_HEADERS = {
	"Content-Type": "application/xml; charset=utf-8",
	Cache: "public, max-age=3600, stale-while-revalidate=86400",
};

function escapeXml(value: unknown): string {
	return String(value ?? "")
		.replace(/&/g, "&amp;")
		.replace(/</g, "&lt;")
		.replace(/>/g, "&gt;")
		.replace(/"/g, "&quot;")
		.replace(/'/g, "&apos;");
}

function parseLastmod(value: unknown, fallback: string): string {
	if (typeof value !== "string") return fallback;
	const date = new Date(value);
	return Number.isNaN(date.getTime())
		? fallback
		: date.toISOString().slice(0, 10);
}

function urlEntry(
	path: string,
	base: string,
	changefreq: string,
	priority: string,
	lastmod?: string,
): string {
	const loc = `${base}${path}`;
	const enLoc = `${base}${path === "/" ? "/?lang=en" : `${path}?lang=en`}`;
	const lines = [
		"  <url>",
		`	<loc>${escapeXml(loc)}</loc>`,
		`	<xhtml:link rel="alternate" hreflang="id" href="${escapeXml(loc)}" />`,
		`	<xhtml:link rel="alternate" hreflang="en" href="${escapeXml(enLoc)}" />`,
		`	<xhtml:link rel="alternate" hreflang="x-default" href="${escapeXml(loc)}" />`,
	];
	if (lastmod) lines.push(`	<lastmod>${lastmod}</lastmod>`);
	lines.push(
		`	<changefreq>${changefreq}</changefreq>`,
		`	<priority>${priority}</priority>`,
		"  </url>",
	);
	return lines.join("\n");
}

function toArray(value: unknown): unknown[] {
	if (Array.isArray(value)) return value;
	if (
		value &&
		typeof value === "object" &&
		Array.isArray((value as { data?: unknown }).data)
	) {
		return (value as { data: unknown[] }).data;
	}
	return [];
}

async function fetchDynamicEndpoint(endpoint: string): Promise<{
	items: unknown[];
	lastPage: number;
}> {
	// Prefer apiEnvelopeRaw (has meta for pagination). Fall back to default apiRequest
	// for test mocks / older call sites.
	if (typeof apiEnvelopeRaw === "function") {
		const result = await apiEnvelopeRaw(endpoint);
		const body = result?.body as
			| { data?: unknown; meta?: { last_page?: unknown } }
			| null
			| undefined;
		return {
			items: toArray(body),
			lastPage: Math.min(Number(body?.meta?.last_page) || 1, 50),
		};
	}

	const raw = await (apiRequest as (e: string) => Promise<unknown>)(endpoint);
	const obj =
		raw && typeof raw === "object" && !Array.isArray(raw)
			? (raw as { data?: unknown; meta?: { last_page?: unknown } })
			: null;
	return {
		items: toArray(raw),
		lastPage: Math.min(Number(obj?.meta?.last_page) || 1, 50),
	};
}

async function buildSitemap(base: string): Promise<string> {
	const seen = new Set<string>();
	const entries: string[] = [];

	const push = (
		path: string,
		changefreq: string,
		priority: string,
		lastmod?: string,
	) => {
		if (!path || seen.has(path)) return;
		seen.add(path);
		entries.push(urlEntry(path, base, changefreq, priority, lastmod));
	};

	for (const s of STATIC_URLS) {
		let lastmod: string | undefined;
		if (s.batchPage) {
			await getPageBatch(s.batchPage);
			const updatedAt =
				typeof getPageContentUpdatedAt === "function"
					? getPageContentUpdatedAt(s.batchPage)
					: null;
			if (updatedAt) lastmod = parseLastmod(updatedAt, "");
		}
		push(s.path, s.changefreq, s.priority, lastmod);
	}

	const results = await Promise.allSettled(
		DYNAMIC_SOURCES.map(async (src) => {
			const items: unknown[] = [];
			let page = 1;
			let lastPage = 1;

			while (page <= lastPage && page <= 50) {
				const separator = src.endpoint.includes("?") ? "&" : "?";
				const endpoint = `${src.endpoint}${separator}page=${page}`;
				const { items: pageItems, lastPage: lp } =
					await fetchDynamicEndpoint(endpoint);
				items.push(...pageItems);
				lastPage = lp;
				page += 1;
			}

			return { src, items };
		}),
	);
	results.forEach((result) => {
		if (result.status !== "fulfilled") return;
		const { src, items } = result.value;
		for (const item of items) {
			const record = item as {
				slug?: unknown;
				updated_at?: unknown;
				updatedAt?: unknown;
				modified_at?: unknown;
				contentUpdatedAt?: unknown;
			} | null;
			const slug = cleanSlugLoose(record?.slug);
			if (!slug) continue;
			const updatedAt =
				record?.updated_at ??
				record?.updatedAt ??
				record?.modified_at ??
				record?.contentUpdatedAt;
			push(
				`${src.base}/${slug}`,
				src.changefreq,
				src.priority,
				parseLastmod(updatedAt, ""),
			);
		}
	});

	return [
		'<?xml version="1.0" encoding="UTF-8"?>',
		'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
		"",
		entries.join("\n\n"),
		"</urlset>",
		"",
	].join("\n");
}

function fallbackSitemap(base: string): string {
	return [
		'<?xml version="1.0" encoding="UTF-8"?>',
		'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
		"",
		STATIC_URLS.map((s) =>
			urlEntry(s.path, base, s.changefreq, s.priority),
		).join("\n\n"),
		"</urlset>",
		"",
	].join("\n");
}

export const GET: APIRoute = async ({ locals }) => {
	const base = (locals.siteUrl || env.SITE_URL).replace(/\/+$/, "");
	try {
		return new Response(await buildSitemap(base), { headers: XML_HEADERS });
	} catch (e) {
		logger.error("sitemap.failed", {
			error: toApiError(e).message.slice(0, 200),
		});
		try {
			return new Response(fallbackSitemap(base), { headers: XML_HEADERS });
		} catch (_fallbackError) {
			return new Response("Sitemap unavailable", {
				status: 500,
				headers: { "Content-Type": "text/plain; charset=utf-8" },
			});
		}
	}
};
