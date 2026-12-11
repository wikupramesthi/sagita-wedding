import type { SavedPackage, SavedPackageMeta } from "./sitaChatTypes.js";

export const SHORTLIST_KEY = "sita-package-shortlist-v1";
export const MAX_SHORTLIST_ITEMS = 20;

export function isShortlistHref(value: string): boolean {
	return /^\/(?:packages\/[a-z0-9][a-z0-9-]*|vendors|venues(?:#venue-[a-z0-9][a-z0-9-]*)?)$/i.test(
		value,
	);
}

export function sameSavedPackage(
	left: SavedPackage,
	right: SavedPackage,
): boolean {
	return left.href === right.href && left.title === right.title;
}

export function savedPackageKind(
	href: string,
): "package" | "venue" | "vendor" | "other" {
	if (href.startsWith("/packages/")) return "package";
	if (href.startsWith("/venues")) return "venue";
	if (href.startsWith("/vendors")) return "vendor";
	return "other";
}

export function parseSavedPackages(raw: string | null): SavedPackage[] {
	if (!raw) return [];
	try {
		const parsed: unknown = JSON.parse(raw);
		if (!Array.isArray(parsed)) return [];
		return parsed.flatMap((item) => {
			if (!item || typeof item !== "object" || Array.isArray(item)) {
				return [];
			}
			const record = item as Record<string, unknown>;
			if (
				typeof record.title !== "string" ||
				!record.title.trim() ||
				typeof record.href !== "string" ||
				!isShortlistHref(record.href)
			) {
				return [];
			}
			const meta = sanitizeMeta(record.meta);
			return [
				{
					title: record.title.trim().slice(0, 120),
					href: record.href,
					...(meta ? { meta } : {}),
				},
			];
		});
	} catch {
		return [];
	}
}

function sanitizeMeta(value: unknown): SavedPackageMeta | undefined {
	if (!value || typeof value !== "object" || Array.isArray(value)) {
		return undefined;
	}
	const record = value as Record<string, unknown>;
	const clean = (input: unknown, max: number): string | undefined =>
		typeof input === "string" && input.trim()
			? input.trim().slice(0, max)
			: undefined;
	const meta: SavedPackageMeta = {};
	const price = clean(record.price, 40);
	const capacity = clean(record.capacity, 40);
	const description = clean(record.description, 240);
	if (price) meta.price = price;
	if (capacity) meta.capacity = capacity;
	if (description) meta.description = description;
	return Object.keys(meta).length ? meta : undefined;
}

export function readSavedPackages(): SavedPackage[] {
	try {
		return parseSavedPackages(localStorage.getItem(SHORTLIST_KEY));
	} catch (error) {
		console.error("Could not read Sita package shortlist", error);
		return [];
	}
}

export function persistSavedPackages(items: SavedPackage[]): boolean {
	try {
		localStorage.setItem(SHORTLIST_KEY, JSON.stringify(items));
		return true;
	} catch (error) {
		console.error("Could not save Sita package shortlist", error);
		return false;
	}
}
